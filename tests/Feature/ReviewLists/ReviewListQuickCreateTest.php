<?php

namespace Tests\Feature\ReviewLists;

use App\Http\Controllers\Admin\ReviewListsController;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewList;
use App\Models\User;
use App\Services\ReviewList\ReviewListComposer;
use App\Utils\Enums\PostStatus;
use App\View\Components\ReviewLists\QuickCreate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\ReviewLists\Concerns\BuildsReviewLists;
use Tests\TestCase;

#[CoversClass(ReviewListsController::class)]
#[CoversClass(ReviewListComposer::class)]
#[CoversClass(QuickCreate::class)]
class ReviewListQuickCreateTest extends TestCase
{
    use BuildsReviewLists;
    use RefreshDatabase;

    public function test_a_curator_creates_a_default_list_with_the_endorsed_pairs(): void
    {
        $lost = $this->lostPost(['pet_name' => 'Firulais']);
        $endorsed = $this->voted($this->comparison($lost), ['votes_balance' => 3]);
        $endorsedSighting = $this->voted($this->sighting($lost), ['votes_balance' => 1]);
        $neutral = $this->comparison($lost);
        $rejected = $this->voted($this->comparison($lost), ['votes_balance' => -2]);
        $curator = $this->curator();

        $response = $this->actingAs($curator)->post(route('admin.review-lists.store-for-pet', $lost->petable_id));

        $reviewList = ReviewList::query()->firstOrFail();
        $response->assertRedirect(route('admin.review-lists.show', $reviewList))
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, '2 pares votados'));

        $this->assertSame('Lista de similitudes para Firulais', $reviewList->title);
        $this->assertSame($lost->petable_id, $reviewList->focus_pet_id);
        $this->assertSame($curator->id, $reviewList->created_by_user_id);
        $this->assertFalse($reviewList->guest_view_enabled);
        $this->assertTrue($reviewList->expires_at->between(now()->addDays(13), now()->addDays(15)));

        $entries = $reviewList->entries()->orderBy('position')->get();
        $this->assertSame(
            [[$endorsed->getMorphClass(), $endorsed->id], [$endorsedSighting->getMorphClass(), $endorsedSighting->id]],
            $entries->map(fn ($entry): array => [$entry->pairable_type, $entry->pairable_id])->all(),
        );
        $this->assertNotContains($neutral->id, $entries->pluck('pairable_id'));
        $this->assertNotContains($rejected->id, $entries->pluck('pairable_id'));
    }

    public function test_dismissed_and_closed_pairs_are_left_out(): void
    {
        $lost = $this->lostPost();
        $this->voted($this->comparison($lost), ['votes_balance' => 5, 'owner_dismissed_at' => now()]);
        $this->voted($this->comparison($lost, $this->foundPost(['status' => PostStatus::REUNITED->value])), ['votes_balance' => 5]);

        $this->actingAs($this->curator())
            ->post(route('admin.review-lists.store-for-pet', $lost->petable_id))
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'Todavía no hay pares'));

        $this->assertSame(0, ReviewList::query()->firstOrFail()->entries()->count());
    }

    public function test_it_works_from_the_found_side(): void
    {
        $found = $this->foundPost();
        $endorsed = $this->voted($this->comparison(null, $found), ['votes_balance' => 2]);

        $this->actingAs($this->curator())->post(route('admin.review-lists.store-for-pet', $found->petable_id));

        $this->assertSame([$endorsed->id], ReviewList::query()->firstOrFail()->entries()->pluck('pairable_id')->all());
    }

    public function test_it_is_closed_without_the_permission(): void
    {
        $lost = $this->lostPost();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.review-lists.store-for-pet', $lost->petable_id))
            ->assertForbidden();

        $this->assertSame(0, ReviewList::query()->count());
    }

    public function test_the_pet_profile_shows_the_button_to_curators_only(): void
    {
        $lost = $this->lostPost([]);
        $this->voted($this->comparison($lost), ['votes_balance' => 1]);

        $this->actingAs($this->curator())
            ->get(route('pet.profile', $lost->petable_id))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee(route('admin.review-lists.store-for-pet', $lost->petable_id))
            ->assertSee('1 par votado');

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $lost->petable_id))
            ->assertOk()
            ->assertDontSee(route('admin.review-lists.store-for-pet', $lost->petable_id));
    }

    /**
     * @template TPair of PetComparison|PetSightseeing
     *
     * @param  TPair  $pair
     * @param  array<string, mixed>  $attributes
     * @return TPair
     */
    private function voted(PetComparison|PetSightseeing $pair, array $attributes): PetComparison|PetSightseeing
    {
        $pair->forceFill($attributes)->save();

        return $pair;
    }
}
