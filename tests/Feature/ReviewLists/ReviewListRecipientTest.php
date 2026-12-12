<?php

namespace Tests\Feature\ReviewLists;

use App\Enums\ReviewListDecision;
use App\Http\Controllers\ReviewListRecipientController;
use App\Mail\ReviewListLink;
use App\Mail\ReviewListSent;
use App\Models\Contact;
use App\Models\MatchCase;
use App\Models\ReviewListResponse;
use App\Models\Vote;
use App\Services\ReviewList\ReviewListContacts;
use App\Services\ReviewList\ReviewListResponder;
use App\Utils\Enums\PostStatus;
use App\Utils\Votes\VoteItems;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\ReviewLists\Concerns\BuildsReviewLists;
use Tests\TestCase;

#[CoversClass(ReviewListRecipientController::class)]
#[CoversClass(ReviewListResponder::class)]
#[CoversClass(ReviewListContacts::class)]
class ReviewListRecipientTest extends TestCase
{
    use BuildsReviewLists;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
        Permission::findOrCreate('manage posts');
    }

    public function test_the_signed_link_opens_the_family_page(): void
    {
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $reviewList = $this->reviewList([$comparison]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->get($recipient->signedUrl())
            ->assertOk()
            ->assertSee($comparison->reference())
            ->assertSee('Ver contacto')
            ->assertDontSee('11 5555 2222');

        $this->assertNotNull($recipient->fresh()->last_seen_at);
    }

    public function test_a_family_only_sees_the_pairs_of_its_own_post(): void
    {
        $lost = $this->lostPost();
        $own = $this->comparison($lost);
        $foreign = $this->comparison();
        $reviewList = $this->reviewList([$own, $foreign]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->get($recipient->signedUrl())
            ->assertOk()
            ->assertSee($own->reference())
            ->assertDontSee($foreign->reference());
    }

    public function test_without_a_valid_link_the_page_offers_a_new_one(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->get(route('review-lists.recipient.show', [$reviewList, $recipient]))
            ->assertForbidden()
            ->assertSee('Pedí un enlace nuevo');

        $this->travel(73)->hours();

        $this->get($recipient->signedUrl())->assertOk();
    }

    public function test_a_lapsed_link_stops_opening_the_page(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $url = $recipient->signedUrl();

        $this->travel(73)->hours();

        $this->get($url)->assertForbidden();
    }

    public function test_the_session_grant_lapses_with_the_link(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->get($recipient->signedUrl())->assertOk();
        $this->get(route('review-lists.recipient.show', [$reviewList, $recipient]))->assertOk();

        $this->travel(73)->hours();

        $this->get(route('review-lists.recipient.show', [$reviewList, $recipient]))->assertForbidden();
    }

    public function test_a_new_link_goes_only_to_the_address_on_file_and_is_rate_limited(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->post(route('review-lists.recipient.request-link', [$reviewList, $recipient]))->assertRedirect();
        $this->post(route('review-lists.recipient.request-link', [$reviewList, $recipient]))->assertRedirect();

        Mail::assertSent(ReviewListLink::class, 1);
        Mail::assertSent(ReviewListLink::class, fn (ReviewListLink $mail): bool => $mail->hasTo('perdido@test.com'));
    }

    public function test_an_expired_list_answers_gone(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $url = $recipient->signedUrl();

        $reviewList->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->get($url)->assertStatus(410);
    }

    public function test_the_logged_in_owner_needs_no_link(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->actingAs($lost->user)
            ->get(route('review-lists.recipient.show', [$reviewList, $recipient]))
            ->assertOk();
    }

    public function test_the_team_gets_a_read_only_preview(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->actingAs($this->curator())
            ->get(route('review-lists.recipient.show', [$reviewList, $recipient]))
            ->assertOk()
            ->assertSee('Vista previa del equipo')
            ->assertDontSee('Ver contacto');

        $this->assertNull($recipient->fresh()->last_seen_at);
    }

    public function test_opening_the_contact_reveals_the_other_side_and_logs_it_once(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $entry = $reviewList->entries()->firstOrFail();

        $this->get($recipient->signedUrl());

        $this->post(route('review-lists.recipient.reveal', [$reviewList, $recipient, $entry]))->assertRedirect();
        $this->post(route('review-lists.recipient.reveal', [$reviewList, $recipient, $entry]));

        $this->get(route('review-lists.recipient.show', [$reviewList, $recipient]))
            ->assertSee('11 5555 2222')
            ->assertSee('encontrado@test.com');

        $this->assertNotNull(ReviewListResponse::query()->firstOrFail()->contacts_seen_at);
        $this->assertDatabaseCount('activity_log', 2);
        $this->assertDatabaseHas('activity_log', ['description' => 'vio los datos de contacto de una lista de revisión']);
    }

    public function test_contacts_are_not_opened_without_access(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $entry = $reviewList->entries()->firstOrFail();

        $this->post(route('review-lists.recipient.reveal', [$reviewList, $recipient, $entry]))->assertForbidden();

        $this->assertDatabaseCount('review_list_responses', 0);
    }

    public function test_a_family_that_asked_for_the_team_keeps_its_contact_hidden(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost, $this->foundPost(['privacy_level' => 3]))]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $entry = $reviewList->entries()->firstOrFail();

        $this->get($recipient->signedUrl())
            ->assertSee('prefiere que la contactemos nosotros')
            ->assertDontSee('Ver contacto');

        $this->post(route('review-lists.recipient.reveal', [$reviewList, $recipient, $entry]))
            ->assertSessionHas('error');

        $this->get(route('review-lists.recipient.show', [$reviewList, $recipient]))->assertDontSee('11 5555 2222');
    }

    public function test_a_pair_whose_post_is_no_longer_active_offers_no_contact_nor_answer(): void
    {
        $lost = $this->lostPost();
        $found = $this->foundPost();
        $reviewList = $this->reviewList([$this->comparison($lost, $found)]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $entry = $reviewList->entries()->firstOrFail();

        $found->forceFill(['status' => PostStatus::REUNITED->value])->save();

        $this->get($recipient->signedUrl())
            ->assertSee('Cerrada: reunida')
            ->assertDontSee('Ver contacto');

        $this->post(route('review-lists.recipient.decide', [$reviewList, $recipient, $entry]), ['decision' => 'confirm'])
            ->assertSessionHas('error');
    }

    public function test_a_deleted_post_takes_the_pair_off_the_page(): void
    {
        $lost = $this->lostPost();
        $found = $this->foundPost();
        $comparison = $this->comparison($lost, $found);
        $reviewList = $this->reviewList([$comparison]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $found->delete();

        $this->get($recipient->signedUrl())
            ->assertOk()
            ->assertDontSee($comparison->reference());
    }

    public function test_a_confirmation_lands_as_an_upvote_and_alerts_the_curator(): void
    {
        $curator = $this->curator();
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $reviewList = $this->reviewList([$comparison], $curator);
        $recipient = $this->recipientFor($reviewList, $lost);
        $entry = $reviewList->entries()->firstOrFail();

        $this->get($recipient->signedUrl());
        $this->post(route('review-lists.recipient.decide', [$reviewList, $recipient, $entry]), ['decision' => 'confirm'])
            ->assertSessionHas('success');

        $this->assertSame(ReviewListDecision::Confirm, ReviewListResponse::query()->firstOrFail()->decision);
        $this->assertTrue(Vote::query()
            ->where('votable_type', $comparison->getMorphClass())
            ->where('votable_id', $comparison->id)
            ->where('user_id', $lost->user_id)
            ->where('vote_type', VoteItems::UP)
            ->exists());
        $this->assertSame(1, $curator->notifications()->count());
        $this->assertSame(0, MatchCase::query()->count());
    }

    public function test_a_discard_needs_a_reason_and_settles_the_pair(): void
    {
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $reviewList = $this->reviewList([$comparison]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $entry = $reviewList->entries()->firstOrFail();

        $this->get($recipient->signedUrl());

        $this->post(route('review-lists.recipient.decide', [$reviewList, $recipient, $entry]), ['decision' => 'discard'])
            ->assertSessionHasErrors('reason');

        $this->post(route('review-lists.recipient.decide', [$reviewList, $recipient, $entry]), [
            'decision' => 'discard',
            'reason' => 'not_my_pet',
        ])->assertSessionHas('success');

        $this->assertNotNull($comparison->fresh()->owner_dismissed_at);
        $this->assertTrue(Vote::query()->where('votable_id', $comparison->id)->where('vote_type', VoteItems::DOWN)->exists());
    }

    public function test_both_families_confirming_opens_the_coincidence_case(): void
    {
        $lost = $this->lostPost();
        $found = $this->foundPost();
        $comparison = $this->comparison($lost, $found);
        $responder = app(ReviewListResponder::class);

        $lostList = $this->reviewList([$comparison]);
        $lostRecipient = $this->recipientFor($lostList, $lost);
        $foundList = $this->reviewList([$comparison]);
        $foundRecipient = $this->recipientFor($foundList, $found);

        $responder->record($lostRecipient, $lostList->entries()->with('pairable')->firstOrFail(), ReviewListDecision::Confirm);
        $this->assertSame(0, MatchCase::query()->count());

        $responder->record($foundRecipient, $foundList->entries()->with('pairable')->firstOrFail(), ReviewListDecision::Confirm);

        $matchCase = MatchCase::query()->firstOrFail();
        $this->assertSame($comparison->id, $matchCase->pet_comparison_id);
        $this->assertNotNull($matchCase->contacts_revealed_at);
    }

    public function test_a_sighting_confirmed_by_the_owner_never_opens_a_case(): void
    {
        $lost = $this->lostPost();
        $sighting = $this->sighting($lost);
        $reviewList = $this->reviewList([$sighting]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->assertTrue(app(ReviewListResponder::class)->record(
            $recipient,
            $reviewList->entries()->with('pairable')->firstOrFail(),
            ReviewListDecision::Confirm,
        ));

        $this->assertSame(0, MatchCase::query()->count());
    }

    public function test_a_family_cannot_answer_a_pair_that_is_not_theirs(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost), $this->comparison()]);
        $recipient = $this->recipientFor($reviewList, $lost);
        $foreign = $reviewList->entries()->get()->last();

        $this->get($recipient->signedUrl());

        $this->post(route('review-lists.recipient.decide', [$reviewList, $recipient, $foreign]), ['decision' => 'confirm'])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('review_list_responses', 0);
    }

    public function test_the_email_leads_with_photos_and_leaves_dates_and_places_out(): void
    {
        $lost = $this->lostPost();
        $found = $this->foundPost(['found_at' => now()->subDays(3)]);
        $comparison = $this->comparison($lost, $found);
        $reviewList = $this->reviewList([$comparison], null, ['public_note' => 'Revisá con calma']);
        $recipient = $this->recipientFor($reviewList, $lost);

        $html = (new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()))->render();

        $this->assertStringContainsString('storage/comparisons/', $html);
        $this->assertStringContainsString('signature=', $html);
        $this->assertStringContainsString('Revisá con calma', $html);
        $this->assertStringNotContainsString($comparison->reference(), $html);
        $this->assertStringNotContainsString($found->found_at->format('d/m/Y'), $html);
        $this->assertStringNotContainsString(' km', $html);
        $this->assertStringNotContainsString('11 5555 2222', $html);
    }

    public function test_dates_places_and_scores_wait_behind_a_toggle(): void
    {
        $lost = $this->lostPost();
        $found = $this->foundPost(['found_at' => now()->subDays(3)]);
        $reviewList = $this->reviewList([$this->comparison($lost, $found)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->get($recipient->signedUrl())
            ->assertOk()
            ->assertSeeInOrder([
                'Foto de las dos mascotas',
                'Ver fecha, zona y más datos',
                'x-show="details"',
                '88% de similitud',
                'a 4 km',
                $found->found_at->format('d/m/Y'),
            ], false);
    }

    public function test_sightings_lead_with_a_warning_that_nobody_kept_the_pet(): void
    {
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $sighting = $this->sighting($lost);
        $reviewList = $this->reviewList([$comparison, $sighting]);
        $recipient = $this->recipientFor($reviewList, $lost);
        [$sightingEntry, $comparisonEntry] = [
            $reviewList->entries()->where('pairable_type', $sighting->getMorphClass())->firstOrFail(),
            $reviewList->entries()->where('pairable_type', $comparison->getMorphClass())->firstOrFail(),
        ];

        $page = $this->get($recipient->signedUrl())->assertOk();

        $page->assertSeeInOrder(['id="par-'.$sightingEntry->id.'"', 'nadie retuvo a esta mascota', 'id="par-'.$comparisonEntry->id.'"'], false);
        $this->assertSame(1, substr_count($page->getContent(), 'aria-label="Avistaje: nadie retuvo a esta mascota"'));

        $html = (new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()))->render();
        $this->assertSame(1, substr_count($html, 'nadie retuvo a esta mascota'));
        $this->assertLessThan(strpos($html, '#par-'.$comparisonEntry->id), strpos($html, '#par-'.$sightingEntry->id));
    }

    public function test_the_lost_family_is_asked_about_its_own_pet_with_neutral_answers(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->get($recipient->signedUrl())
            ->assertSee('Lista de similitudes para '.$lost->pet_name)
            ->assertSee('¿Reconocés a tu mascota?')
            ->assertSee('Es la misma mascota')
            ->assertSee('No es la misma')
            ->assertSee('Tengo dudas')
            ->assertSee('vence en 3 días')
            ->assertDontSee('Es mi mascota')
            ->assertDontSee('Lista '.$reviewList->reference());
    }

    public function test_the_finder_is_asked_about_the_pet_they_found(): void
    {
        $found = $this->foundPost();
        $reviewList = $this->reviewList([$this->comparison(null, $found)]);
        $recipient = $this->recipientFor($reviewList, $found);

        $this->get($recipient->signedUrl())
            ->assertSee('¿Es la mascota que encontraste?')
            ->assertDontSee('¿Reconocés a tu mascota?');

        $mail = new ReviewListSent($reviewList, $recipient, $recipient->signedUrl());
        $this->assertStringContainsString('¿Es la mascota que encontraste?', $mail->envelope()->subject);
        $this->assertStringContainsString('vos la viste en persona', $mail->render());
    }

    public function test_whoever_saw_the_pet_is_not_warned_about_their_own_sighting(): void
    {
        $seen = $this->seenPost();
        $reviewList = $this->reviewList([$this->sighting(null, $seen)]);
        $recipient = $this->recipientFor($reviewList, $seen);

        $this->get($recipient->signedUrl())
            ->assertSee('¿Es la mascota que viste?')
            ->assertDontSee('nadie retuvo a esta mascota');

        $this->assertStringNotContainsString(
            'nadie retuvo a esta mascota',
            (new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()))->render(),
        );
    }

    public function test_a_post_without_a_pet_name_gets_a_generic_title(): void
    {
        $found = $this->foundPost(['pet_name' => '']);
        $reviewList = $this->reviewList([$this->comparison(null, $found)]);
        $recipient = $this->recipientFor($reviewList, $found);

        $this->get($recipient->signedUrl())->assertSee('Lista de similitudes para tu publicación');
    }

    public function test_a_recipient_without_a_name_is_greeted_plainly(): void
    {
        $lost = $this->lostPost(['contact_id' => Contact::factory()->create(['firstname' => '', 'lastname' => '', 'email' => 'sin-nombre@test.com']), 'user_id' => null]);
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $html = (new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()))->render();

        $this->assertStringContainsString('<p>Hola,</p>', $html);
        $this->assertStringContainsString('Lista de similitudes para '.$lost->pet_name, $html);
        $this->assertStringNotContainsString('Hola Familia', $html);
    }

    public function test_found_pairs_carry_the_transit_disclaimer_for_the_lost_family(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost), $this->sighting($lost)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $page = $this->get($recipient->signedUrl())->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), 'aria-label="Mascota en tránsito"'));

        $html = (new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()))->render();
        $this->assertSame(1, substr_count($html, 'Mascota en tránsito'));
    }

    public function test_the_finder_is_not_shown_the_transit_disclaimer_about_their_own_post(): void
    {
        $found = $this->foundPost();
        $reviewList = $this->reviewList([$this->comparison(null, $found)]);
        $recipient = $this->recipientFor($reviewList, $found);

        $this->get($recipient->signedUrl())->assertDontSee('Mascota en tránsito');
        $this->assertStringNotContainsString(
            'Mascota en tránsito',
            (new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()))->render(),
        );
    }

    public function test_a_sighting_always_says_how_long_ago_it_happened(): void
    {
        $lost = $this->lostPost();
        $seen = $this->seenPost(['seen_at' => now()->subHours(5)]);
        $reviewList = $this->reviewList([$this->sighting($lost, $seen)]);
        $recipient = $this->recipientFor($reviewList, $lost);

        $this->get($recipient->signedUrl())
            ->assertSeeInOrder(['Vista', 'hace 5 horas', 'Ver fecha, zona y más datos']);

        $this->assertStringContainsString(
            'Vista hace 5 horas',
            (new ReviewListSent($reviewList, $recipient, $recipient->signedUrl()))->render(),
        );
    }
}
