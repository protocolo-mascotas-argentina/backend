<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Http\Controllers\PetSightseeingMatchController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\Profile;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Community\CaseHelpers;
use App\Services\Community\FacePile;
use App\Services\Feed\WeeklyReunionsFeed;
use App\Utils\Enums\PostStatus;
use App\View\Components\Community\SightingCredit;
use App\View\Components\WallReunionStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CaseHelpers::class)]
#[CoversClass(FacePile::class)]
#[CoversClass(SightingCredit::class)]
#[CoversClass(WeeklyReunionsFeed::class)]
#[CoversClass(WallReunionStory::class)]
#[CoversClass(PetController::class)]
#[CoversClass(PetSightseeingMatchController::class)]
class CaseHelpersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_helpers_are_supporters_commenters_voters_and_public_sighting_reporters(): void
    {
        $owner = User::factory()->create();
        $lost = LostPet::factory()->create(['user_id' => $owner->id]);

        $supporter = $this->member('apoya');
        $supporter->support($lost);

        $commenter = $this->member('comenta');
        $lost->petable->commentAsUser($commenter, 'Lo vi por Mitre');

        $comparisonVoter = $this->member('vota_par');
        $comparison = PetComparison::create(['lost_pet_id' => $lost->id, 'found_pet_id' => FoundPet::factory()->create()->id, 'score' => 900, 'match' => 90, 'version' => 6]);
        $comparisonVoter->upVote($comparison);

        $publicReporter = $this->member('vio_publico');
        $privateReporter = $this->member('vio_reservado');
        $publicSighting = $this->sighting($lost, $publicReporter, privacyLevel: 1);
        $this->sighting($lost, $privateReporter, privacyLevel: 3);

        $sightingVoter = $this->member('vota_avistaje');
        $sightingVoter->downVote($publicSighting);

        $owner->support($lost);
        $this->member('ajeno')->support(LostPet::factory()->create());

        $helpers = app(CaseHelpers::class)->query($lost)->pluck('username')->sort()->values()->all();

        $this->assertSame(['apoya', 'comenta', 'vio_publico', 'vota_avistaje', 'vota_par'], $helpers);
    }

    public function test_the_reunion_story_thanks_the_people_who_helped(): void
    {
        $lost = $this->reunitedLostPet();
        $public = $this->member('apoya');
        $private = $this->member('reservado', public: false);
        $public->support($lost);
        $private->support($lost);

        $this->get(route('pet.profile', $lost->petable))
            ->assertOk()
            ->assertSee('data-reunion-helpers', false)
            ->assertSee('2 personas de la comunidad acompañaron esta búsqueda.')
            ->assertSee('data-face="'.$public->id.'"', false)
            ->assertDontSee('data-face="'.$private->id.'"', false);
    }

    public function test_a_reunion_nobody_helped_on_shows_no_helpers_line(): void
    {
        $lost = $this->reunitedLostPet();

        $this->get(route('pet.profile', $lost->petable))
            ->assertOk()
            ->assertSee('La historia del reencuentro')
            ->assertDontSee('data-reunion-helpers', false);
    }

    public function test_the_wall_story_carries_the_helpers(): void
    {
        $lost = $this->reunitedLostPet();
        $helper = $this->member('apoya');
        $helper->support($lost);
        $this->member('reservado', public: false)->support($lost);

        $this->get(route('home.full'))
            ->assertOk()
            ->assertSee('data-helpers-count="2"', false)
            ->assertSee('apoya', false)
            ->assertSee('https:\/\/example.com\/apoya.jpg', false)
            ->assertDontSee('reservado.jpg', false);
    }

    public function test_sightings_credit_public_reporters_only(): void
    {
        $public = $this->member('vio_publico');
        $privateProfile = $this->member('perfil_reservado', public: false);
        $restricted = $this->member('aviso_reservado');

        $render = fn (User $user, int $level): string => (string) $this->blade(
            '<x-community.sighting-credit :seen-pet="$seenPet" />',
            ['seenPet' => SeenPet::factory()->create(['user_id' => $user->id, 'privacy_level' => $level])],
        );

        $this->assertStringContainsString('Visto por', $render($public, 1));
        $this->assertStringContainsString('@vio_publico', $render($public, 1));
        $this->assertStringNotContainsString('Visto por', $render($privateProfile, 1));
        $this->assertStringNotContainsString('Visto por', $render($restricted, 2));
    }

    public function test_the_lost_pet_page_credits_who_saw_it(): void
    {
        $lost = LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
        ]);
        $reporter = $this->member('vio_publico');
        $this->sighting($lost, $reporter, privacyLevel: 1);

        $this->get(route('pet.profile', $lost->petable))
            ->assertOk()
            ->assertSee('data-sighting-credit="'.$reporter->id.'"', false);
    }

    public function test_the_sightings_list_credits_who_saw_each_pet(): void
    {
        $lost = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $reporter = $this->member('vio_publico');
        $this->sighting($lost, $reporter, privacyLevel: 1);

        $this->get(route('pet.sightseeings.index'))
            ->assertOk()
            ->assertSee('data-sighting-credit="'.$reporter->id.'"', false);
    }

    private function member(string $username, bool $public = true): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'avatar' => 'https://example.com/'.$username.'.jpg',
            'email_verified_at' => now(),
        ]);

        Profile::create(['user_id' => $user->id, 'name' => 'Ana', 'lastname' => 'López', 'is_public' => $public]);

        return $user->refresh();
    }

    private function sighting(LostPet $lost, User $reporter, int $privacyLevel): PetSightseeing
    {
        $seen = SeenPet::factory()->create([
            'user_id' => $reporter->id,
            'privacy_level' => $privacyLevel,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetSightseeing::create([
            'lost_pet_id' => $lost->id,
            'seen_pet_id' => $seen->id,
            'match' => 95,
            'score' => 900,
            'distance' => 2,
            'version' => 6,
            'votes_balance' => 0,
        ]);
    }

    private function reunitedLostPet(): LostPet
    {
        $reunitedPet = ReunitedPet::factory()->create(['reunited_at' => now()->subDay(), 'story' => 'Volvió gracias a todos.']);

        $lost = LostPet::factory()->create([
            'status' => PostStatus::REUNITED->value,
            'lost_at' => now()->subDays(10),
            'reunited_at' => now()->subDay(),
            'reunited_pet_id' => $reunitedPet->id,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create()->id,
        ]);

        $reunitedPet->lost()->associate($lost)->save();

        return $lost;
    }
}
