<?php

namespace Tests\Feature\ReviewLists;

use App\Actions\GenerateComparisonThumbnail;
use App\Console\Commands\Background\PurgeReviewLists;
use App\Enums\ReviewListDecision;
use App\Http\Controllers\PetMatchController;
use App\Http\Controllers\ReviewListGuestController;
use App\Models\ReviewList;
use App\Models\User;
use App\Models\Vote;
use App\Services\Comparison\ComparisonThumbnail;
use App\Services\ReviewList\ReviewListResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\ReviewLists\Concerns\BuildsReviewLists;
use Tests\TestCase;

#[CoversClass(ReviewListGuestController::class)]
#[CoversClass(PurgeReviewLists::class)]
#[CoversClass(GenerateComparisonThumbnail::class)]
#[CoversClass(PetMatchController::class)]
class ReviewListGuestAndPurgeTest extends TestCase
{
    use BuildsReviewLists;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
        Permission::findOrCreate('manage posts');
        config(['biz.whatsapp_support_phone' => '5491155550000']);
    }

    public function test_the_guest_view_is_off_until_the_team_turns_it_on(): void
    {
        $reviewList = $this->reviewList([$this->comparison()]);

        $this->get(route('review-lists.guest', $reviewList))->assertNotFound();
    }

    public function test_the_guest_view_shows_pairs_without_any_contact(): void
    {
        $comparison = $this->comparison();
        $reviewList = $this->reviewList([$comparison], null, ['title' => 'Lista compartida']);
        $reviewList->forceFill(['guest_view_enabled' => true])->save();

        $this->get(route('review-lists.guest', $reviewList))
            ->assertOk()
            ->assertSee($comparison->reference())
            ->assertSee('wa.me/?text=', false)
            ->assertSee('Iniciá sesión para escribirnos')
            ->assertDontSee('wa.me/5491155550000', false)
            ->assertDontSee('11 5555 1111')
            ->assertDontSee('perdido@test.com');
    }

    public function test_the_guest_view_puts_sightings_first_with_their_warning(): void
    {
        $comparison = $this->comparison();
        $sighting = $this->sighting();
        $reviewList = $this->reviewList([$comparison, $sighting]);
        $reviewList->forceFill(['guest_view_enabled' => true])->save();

        $this->get(route('review-lists.guest', $reviewList))
            ->assertOk()
            ->assertSeeInOrder(['nadie retuvo a esta mascota', $sighting->reference(), 'Mascota en tránsito', $comparison->reference()]);
    }

    public function test_signed_in_visitors_can_write_to_the_team_about_a_pair(): void
    {
        $comparison = $this->comparison();
        $reviewList = $this->reviewList([$comparison]);
        $reviewList->forceFill(['guest_view_enabled' => true])->save();

        $this->actingAs(User::factory()->create())
            ->get(route('review-lists.guest', $reviewList))
            ->assertOk()
            ->assertSee('wa.me/5491155550000', false)
            ->assertSee(urlencode($comparison->reference()), false);
    }

    public function test_an_expired_guest_view_answers_gone(): void
    {
        $reviewList = $this->reviewList([$this->comparison()]);
        $reviewList->forceFill(['guest_view_enabled' => true, 'expires_at' => now()->subDay()])->save();

        $this->get(route('review-lists.guest', $reviewList))->assertStatus(410);
    }

    public function test_the_guest_view_is_found_by_its_opaque_handle_only(): void
    {
        $reviewList = $this->reviewList([]);
        $reviewList->forceFill(['guest_view_enabled' => true])->save();

        $this->get('/listas/'.$reviewList->id)->assertNotFound();
    }

    public function test_purge_drops_lists_past_their_grace_period_and_keeps_the_votes(): void
    {
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $stale = $this->reviewList([$comparison]);
        $recipient = $this->recipientFor($stale, $lost);
        app(ReviewListResponder::class)->record($recipient, $stale->entries()->with('pairable')->firstOrFail(), ReviewListDecision::Confirm);

        $graced = $this->reviewList([$this->comparison()]);
        $alive = $this->reviewList([$this->comparison()]);

        $stale->forceFill(['expires_at' => now()->subDays(8)])->save();
        $graced->forceFill(['expires_at' => now()->subDays(3)])->save();

        $this->artisan('app:purge-review-lists')->assertSuccessful();

        $this->assertNull(ReviewList::find($stale->id));
        $this->assertNotNull(ReviewList::find($graced->id));
        $this->assertNotNull(ReviewList::find($alive->id));
        $this->assertDatabaseCount('review_list_responses', 0);
        $this->assertDatabaseMissing('review_list_recipients', ['review_list_id' => $stale->id]);
        $this->assertSame(1, Vote::query()->where('votable_id', $comparison->id)->count());
    }

    public function test_a_dry_run_purges_nothing(): void
    {
        $reviewList = $this->reviewList([]);
        $reviewList->forceFill(['expires_at' => now()->subDays(30)])->save();

        $this->artisan('app:purge-review-lists --dry-run')->expectsOutput('1 listas para eliminar.');

        $this->assertNotNull(ReviewList::find($reviewList->id));
    }

    public function test_a_sighting_gets_its_own_side_by_side_picture(): void
    {
        $sighting = $this->sighting();
        $comparison = $this->comparison();
        $thumbnail = app(ComparisonThumbnail::class);

        $this->assertNotNull($thumbnail->url($sighting));
        $this->assertStringStartsWith("sightings/{$sighting->id}-", $thumbnail->path($sighting));
        $this->assertStringStartsWith("comparisons/{$comparison->id}-", $thumbnail->path($comparison));
        Storage::disk('public')->assertExists($thumbnail->path($sighting));
    }

    public function test_a_shared_guest_link_previews_as_an_invitation_to_help(): void
    {
        $lost = $this->lostPost(['pet_name' => 'Rocco']);
        $reviewList = $this->reviewList([$this->comparison($lost)], null, ['focus_pet_id' => $lost->petable_id]);
        $reviewList->forceFill(['guest_view_enabled' => true])->save();

        $this->get(route('review-lists.guest', $reviewList))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Ayudanos con el caso de Rocco', false)
            ->assertSee('Ayudanos a avanzar con el caso de Rocco: mirá estas fotos y dejanos tu opinión', false)
            ->assertSee('storage/comparisons/', false)
            ->assertSee('noindex', false);
    }

    public function test_a_list_without_a_pet_invites_to_help_with_the_case(): void
    {
        $reviewList = $this->reviewList([$this->comparison()]);
        $reviewList->forceFill(['guest_view_enabled' => true])->save();

        $this->get(route('review-lists.guest', $reviewList))
            ->assertOk()
            ->assertSee('Ayudanos con este caso', false);
    }

    public function test_the_matches_page_links_open_lists_waiting_for_votes(): void
    {
        $open = $this->reviewList([$this->comparison(), $this->sighting()], null, ['title' => 'Lista abierta']);
        $open->forceFill(['guest_view_enabled' => true])->save();

        $private = $this->reviewList([$this->comparison()], null, ['title' => 'Lista privada']);

        $expired = $this->reviewList([$this->comparison()], null, ['title' => 'Lista vencida']);
        $expired->forceFill(['guest_view_enabled' => true, 'expires_at' => now()->subDay()])->save();

        $empty = $this->reviewList([], null, ['title' => 'Lista vacía']);
        $empty->forceFill(['guest_view_enabled' => true])->save();

        $this->get(route('pet.matches.index'))
            ->assertOk()
            ->assertSee('Listas esperando tu voto')
            ->assertSee($open->guestUrl(), false)
            ->assertSee('Lista abierta · 2 pares')
            ->assertDontSee($private->guestUrl(), false)
            ->assertDontSee($expired->guestUrl(), false)
            ->assertDontSee($empty->guestUrl(), false);
    }

    public function test_the_matches_page_hides_the_chips_without_open_lists(): void
    {
        $this->get(route('pet.matches.index'))
            ->assertOk()
            ->assertDontSee('Listas esperando tu voto');
    }
}
