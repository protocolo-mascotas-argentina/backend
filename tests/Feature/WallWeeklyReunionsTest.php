<?php

namespace Tests\Feature;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Services\Feed\WeeklyReunionsFeed;
use App\Utils\Enums\PostStatus;
use App\View\Components\WallReunionStory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(WeeklyReunionsFeed::class)]
#[CoversClass(WallReunionStory::class)]
class WallWeeklyReunionsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        LostPet::query()->where('status', PostStatus::REUNITED->value)->update(['reunited_at' => now()->subYear()]);
        FoundPet::query()->where('status', PostStatus::REUNITED->value)->update(['reunited_at' => now()->subYear()]);
    }

    public function test_the_wall_lists_this_weeks_reunions_with_their_story(): void
    {
        $lost = $this->reunitedLostPet(lostDaysAgo: 12, reunitedDaysAgo: 1, reunion: [
            'story' => 'Lo encontró una vecina gracias al afiche.',
            'testimonial' => 'Gracias a todos por compartir.',
            'testimonial_author' => 'Familia Pérez',
            'testimonial_consent' => true,
        ]);

        $response = $this->get(route('home.full'));

        $response->assertOk();
        $response->assertSee('Reencuentros de esta semana');
        $response->assertSee('data-mmn="'.$lost->petable_id.'"', false);
        $response->assertSee('data-headline="Volvió a casa tras 11 días de búsqueda"', false);
        $response->assertSee('data-story="Lo encontró una vecina gracias al afiche."', false);
        $response->assertSee('data-testimonial="Gracias a todos por compartir."', false);
        $response->assertSee('data-when="ayer"', false);
        $response->assertSee(route('pet.profile', $lost->petable_id).'#reencuentro', false);
    }

    public function test_the_row_quietly_links_to_the_reunions_wall(): void
    {
        $this->reunitedLostPet(lostDaysAgo: 5, reunitedDaysAgo: 1);

        $this->get(route('home.full'))
            ->assertOk()
            ->assertSee('data-reunions-wall-link', false)
            ->assertSee(route('reunions.index'), false);
    }

    public function test_the_footer_links_to_the_reunions_wall_even_on_a_quiet_week(): void
    {
        $this->get(route('home.full'))
            ->assertOk()
            ->assertDontSee('data-reunions-wall-link', false)
            ->assertSee(route('reunions.index'), false);
    }

    public function test_the_row_is_hidden_on_a_week_without_reunions(): void
    {
        $this->reunitedLostPet(lostDaysAgo: 30, reunitedDaysAgo: 10);

        $this->get(route('home.full'))
            ->assertOk()
            ->assertDontSee('id="mm-reunions-title"', false);
    }

    public function test_only_reunions_from_the_last_seven_days_are_listed_newest_first(): void
    {
        $older = $this->reunitedLostPet(lostDaysAgo: 20, reunitedDaysAgo: 6);
        $newer = $this->reunitedLostPet(lostDaysAgo: 3, reunitedDaysAgo: 0);
        $tooOld = $this->reunitedLostPet(lostDaysAgo: 20, reunitedDaysAgo: 9);
        $stillActive = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value, 'reunited_at' => now()]);

        $ids = app(WeeklyReunionsFeed::class)->recent()->pluck('id')->all();

        $this->assertSame([$newer->id, $older->id], $ids);
        $this->assertNotContains($tooOld->id, $ids);
        $this->assertNotContains($stillActive->id, $ids);
    }

    public function test_a_reunion_closing_a_lost_and_a_found_post_shows_once_as_the_lost_one(): void
    {
        $lost = $this->reunitedLostPet(lostDaysAgo: 5, reunitedDaysAgo: 1);
        $found = FoundPet::factory()->create([
            'status' => PostStatus::REUNITED->value,
            'reunited_at' => now()->subDay(),
            'reunited_pet_id' => $lost->reunited_pet_id,
        ]);

        $posts = app(WeeklyReunionsFeed::class)->recent();

        $this->assertCount(1, $posts);
        $this->assertSame($lost->id, $posts->first()->id);
        $this->assertSame('lost', $posts->first()->getAttribute('_kind'));
        $this->assertNotSame($found->petable_id, $posts->first()->petable_id);
    }

    public function test_a_testimonial_without_consent_is_never_shown(): void
    {
        $this->reunitedLostPet(lostDaysAgo: 4, reunitedDaysAgo: 2, reunion: [
            'testimonial' => 'Texto privado de la familia.',
            'testimonial_consent' => false,
        ]);

        $this->get(route('home.full'))
            ->assertOk()
            ->assertSee('Reencuentros de esta semana')
            ->assertDontSee('Texto privado de la familia.');
    }

    public function test_headline_wording_follows_the_post_and_the_days_apart(): void
    {
        $sameDay = $this->reunitedLostPet(lostDaysAgo: 0, reunitedDaysAgo: 0);
        $found = FoundPet::factory()->create([
            'status' => PostStatus::REUNITED->value,
            'found_at' => now()->subDays(4),
            'reunited_at' => now()->subDays(3),
        ]);
        $found->setAttribute('_kind', 'found');

        $this->assertSame('Volvió a casa el mismo día', (new WallReunionStory($sameDay))->headline());
        $this->assertSame('Volvió con su familia tras 1 día en tránsito', (new WallReunionStory($found))->headline());
    }

    public function test_a_match_case_reunion_without_story_gets_a_default_line(): void
    {
        $lost = $this->reunitedLostPet(lostDaysAgo: 8, reunitedDaysAgo: 1, reunion: [
            'story' => null,
            'source' => 'mision_mascota',
        ]);

        $story = (new WallReunionStory($lost->load('reunitedPet')))->story();

        $this->assertStringContainsString('coincidencia', $story);
    }

    /**
     * @param  array<string, mixed>  $reunion
     */
    private function reunitedLostPet(int $lostDaysAgo, int $reunitedDaysAgo, array $reunion = []): LostPet
    {
        $reunitedAt = now()->subDays($reunitedDaysAgo);

        $reunitedPet = ReunitedPet::factory()->create(['reunited_at' => $reunitedAt, ...$reunion]);

        $lost = LostPet::factory()->create([
            'status' => PostStatus::REUNITED->value,
            'lost_at' => now()->subDays($lostDaysAgo),
            'reunited_at' => $reunitedAt,
            'reunited_pet_id' => $reunitedPet->id,
        ]);

        $reunitedPet->lost()->associate($lost)->save();

        return $lost;
    }
}
