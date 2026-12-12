<?php

namespace Tests\Feature;

use App\Http\Controllers\MeetupsController;
use App\Http\Controllers\PetMatchController;
use App\Http\Controllers\PetSupportController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Meetup;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\Profile;
use App\Models\User;
use App\Services\Community\FacePile;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\View\Components\AvatarStack;
use App\View\Components\UserAvatar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(FacePile::class)]
#[CoversClass(AvatarStack::class)]
#[CoversClass(UserAvatar::class)]
#[CoversClass(PetSupportController::class)]
#[CoversClass(PetMatchController::class)]
#[CoversClass(MeetupsController::class)]
class CommunityFacesTest extends TestCase
{
    use RefreshDatabase;

    public function test_faces_skip_private_profiles_and_put_real_pictures_first(): void
    {
        $initials = $this->member('initials', public: true, picture: false);
        $private = $this->member('private', public: false);
        $noProfile = User::factory()->create(['username' => 'noprofile', 'avatar' => 'https://example.com/x.jpg']);
        $pictured = $this->member('pictured', public: true);

        $faces = app(FacePile::class)->pick([$initials, $private, $noProfile, $pictured], null);

        $this->assertSame(['pictured', 'initials'], $faces->pluck('username')->all());
    }

    public function test_the_viewer_comes_first_even_with_a_private_profile_unless_excluded(): void
    {
        $other = $this->member('other', public: true);
        $viewer = $this->member('viewer', public: false);

        $facePile = app(FacePile::class);

        $this->assertSame(['viewer', 'other'], $facePile->pick([$other, $viewer], $viewer)->pluck('username')->all());
        $this->assertSame(['other'], $facePile->pick([$other, $viewer], $viewer, excludeViewer: true)->pluck('username')->all());
    }

    public function test_faces_are_capped(): void
    {
        $users = collect(range(1, FacePile::FACES + 3))->map(fn (int $i): User => $this->member("m{$i}", public: true));

        $this->assertCount(FacePile::FACES, app(FacePile::class)->pick($users, null));
    }

    public function test_the_supporters_list_shows_usernames_and_hides_private_pictures(): void
    {
        $lostPet = LostPet::factory()->create(['user_id' => User::factory()->create()->id]);
        $public = $this->member('ana_rescata', public: true, name: 'Ana Real López');
        $private = $this->member('reservado', public: false, name: 'Pedro Privado');
        $public->support($lostPet);
        $private->support($lostPet);

        $response = $this->getJson(route('pet.support.list', ['post_type' => 'lost', 'post_id' => $lostPet->id]))
            ->assertOk()
            ->assertJsonMissing(['name' => 'Ana Real López'])
            ->assertJsonMissing(['name' => 'Pedro Privado']);

        $supporters = collect($response->json('supporters'))->keyBy('username');
        $this->assertSame('ana_rescata', $supporters['ana_rescata']['name']);
        $this->assertSame('https://example.com/ana_rescata.jpg', $supporters['ana_rescata']['avatar_url']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $supporters['reservado']['avatar_url']);
    }

    public function test_the_support_widget_no_longer_calls_an_external_avatar_service(): void
    {
        $this->assertStringNotContainsString(
            'ui-avatars.com',
            file_get_contents(resource_path('views/components/pet/support-widget.blade.php')),
        );
    }

    public function test_the_pet_page_shows_the_faces_of_its_supporters(): void
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        $lostPet = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => User::factory()->create()->id,
        ]);
        $public = $this->member('ana_rescata', public: true);
        $private = $this->member('reservado', public: false);
        $public->support($lostPet);
        $private->support($lostPet);
        $lostPet->update(['supports_count' => 2]);

        $this->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('data-face="'.$public->id.'"', false)
            ->assertDontSee('data-face="'.$private->id.'"', false)
            ->assertSee('+1', false);
    }

    public function test_an_avatar_of_a_private_profile_shows_initials_without_a_link(): void
    {
        $private = $this->member('reservado', public: false);
        $public = $this->member('visible', public: true);

        $privateHtml = (string) $this->blade('<x-user-avatar :user="$user" />', ['user' => $private]);
        $publicHtml = (string) $this->blade('<x-user-avatar :user="$user" />', ['user' => $public]);

        $this->assertStringNotContainsString('href=', $privateHtml);
        $this->assertStringNotContainsString('example.com/reservado.jpg', $privateHtml);
        $this->assertStringContainsString('href="'.route('user.profile.public', 'visible').'"', $publicHtml);
        $this->assertStringContainsString('example.com/visible.jpg', $publicHtml);
    }

    public function test_the_viewer_always_sees_their_own_picture(): void
    {
        $viewer = $this->member('yo', public: false);
        $this->actingAs($viewer);

        $html = (string) $this->blade('<x-user-avatar :user="$user" />', ['user' => $viewer]);

        $this->assertStringContainsString('example.com/yo.jpg', $html);
    }

    public function test_the_comparison_report_shows_who_voted_without_saying_which_way(): void
    {
        Permission::findOrCreate('manage posts');
        Storage::fake('public');
        $comparison = $this->comparison();
        $voter = $this->member('opina', public: true);
        $voter->upVote($comparison);

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('data-voters', false)
            ->assertSee('data-face="'.$voter->id.'"', false)
            ->assertSee('votersLabel(1)', false);
    }

    public function test_the_viewer_votes_are_drawn_by_the_page_not_the_stack(): void
    {
        Permission::findOrCreate('manage posts');
        Storage::fake('public');
        $comparison = $this->comparison();
        $viewer = $this->member('yo', public: true);
        $viewer->upVote($comparison);

        $this->actingAs($viewer)
            ->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('data-viewer-face', false)
            ->assertDontSee('data-face="'.$viewer->id.'"', false)
            ->assertSee('votersLabel(0)', false);
    }

    public function test_charlas_show_attendee_faces_only_to_members(): void
    {
        $meetup = Meetup::factory()->published()->create();
        $attendee = $this->member('asiste', public: true);
        $meetup->attendees()->attach($attendee);

        $this->get(route('meetups.index'))
            ->assertOk()
            ->assertDontSee('data-face="'.$attendee->id.'"', false);

        $viewer = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($viewer)->get(route('meetups.index'))
            ->assertOk()
            ->assertSee('data-face="'.$attendee->id.'"', false);

        $this->actingAs($viewer)->get(route('meetups.show', $meetup))
            ->assertOk()
            ->assertSee('data-face="'.$attendee->id.'"', false);
    }

    public function test_the_dashboard_topbar_shows_the_viewers_picture(): void
    {
        $viewer = $this->member('yo', public: false);

        $this->actingAs($viewer)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('class="h-8 w-8 shrink-0 rounded-full object-cover" data-topbar-avatar', false)
            ->assertSee('example.com/yo.jpg', false);
    }

    public function test_the_site_header_shows_the_viewers_picture(): void
    {
        $viewer = $this->member('yo', public: false);

        $this->actingAs($viewer)->get(route('home.full'))
            ->assertOk()
            ->assertSee('src="https://example.com/yo.jpg" alt="Tu foto de perfil" class="h-8 w-8 shrink-0 rounded-full object-cover" data-header-avatar', false);
    }

    private function member(string $username, bool $public, bool $picture = true, string $name = 'Miembro'): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'username' => $username,
            'avatar' => $picture ? 'https://example.com/'.$username.'.jpg' : null,
            'email_verified_at' => now(),
        ]);

        Profile::create(['user_id' => $user->id, 'name' => $name, 'lastname' => 'Test', 'is_public' => $public]);

        return $user->refresh();
    }

    private function comparison(): PetComparison
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create(['species' => Species::DOG->value]),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create(['species' => Species::DOG->value]),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }
}
