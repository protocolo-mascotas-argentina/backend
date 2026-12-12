<?php

namespace Tests\Feature;

use App\Actions\CompletePetAttributes;
use App\Enums\MatchAlertReason;
use App\Enums\NotificationType;
use App\Events\LostPostActivated;
use App\Events\PetSightingMatchDetected;
use App\Jobs\CompletePetAttributesJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Jobs\SendSightingAlertDigestJob;
use App\Listeners\EmailOwnerOfSightingMatch;
use App\Listeners\NotifySightingMatchDetected;
use App\Listeners\NotifyUserOfSightingMatch;
use App\Mail\SightingMatchAlert;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetPhotoSimilarity;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\NewFormSubmission;
use App\Notifications\PotentialSightingFound;
use App\Services\Comparison\SightingAlertMailer;
use App\Services\Comparison\SightingScanner;
use App\Services\Dashboard\FamilyPanel;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\View\Components\Pet\V2\SightingDeck;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * An urgent sighting reaches the lost pet's owner right away (bell and, when
 * paid, email), the team on Telegram, and shows up on the lost pet's page and
 * dashboard.
 */
#[CoversClass(NotifyUserOfSightingMatch::class)]
#[CoversClass(NotifySightingMatchDetected::class)]
#[CoversClass(EmailOwnerOfSightingMatch::class)]
#[CoversClass(SightingAlertMailer::class)]
#[CoversClass(SightingScanner::class)]
#[CoversClass(ScanSightingsForPostJob::class)]
#[CoversClass(SightingDeck::class)]
#[CoversClass(FamilyPanel::class)]
#[CoversClass(NewFormSubmission::class)]
class SightingAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        MatchingSettings::fake(['matchThreshold' => 80, 'urgentSightingHours' => 72]);
        config(['biz.photo_similarity.enabled' => false]);
    }

    public function test_the_lost_owner_gets_a_bell_notification(): void
    {
        $sighting = $this->notifiedSighting();

        event(new PetSightingMatchDetected($sighting));

        $notification = $sighting->lostPet->user->notifications()->sole();
        $this->assertSame(NotificationType::SightingMatchDetected->value, $notification->data['type']);
        $this->assertSame(route('pet.sightseeings.show', $sighting->id), $notification->data['url']);
    }

    public function test_the_sighter_is_not_notified(): void
    {
        $sighting = $this->notifiedSighting();

        event(new PetSightingMatchDetected($sighting));

        $this->assertSame(0, $sighting->seenPet->user->notifications()->count());
    }

    public function test_a_photo_escalated_alert_explains_why(): void
    {
        $sighting = $this->notifiedSighting(['alert_reason' => MatchAlertReason::Photo->value, 'photo_score' => 0.9, 'match' => 70]);

        event(new PetSightingMatchDetected($sighting));

        $this->assertStringContainsString('fotos se parecen', $sighting->lostPet->user->notifications()->sole()->data['body']);
    }

    public function test_the_team_gets_one_telegram_message_per_match_flagging_owners_without_account(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '123']);

        $sighting = $this->notifiedSighting(lostAttributes: ['user_id' => null]);

        event(new PetSightingMatchDetected($sighting));

        Notification::assertSentOnDemand(
            PotentialSightingFound::class,
            function (PotentialSightingFound $notification) use ($sighting): bool {
                $text = $notification->toTelegram(new \stdClass)->toArray()['text'];

                return $notification->petSightseeing->is($sighting) && str_contains($text, 'sin cuenta');
            }
        );
    }

    public function test_no_email_without_the_email_notifications_benefit(): void
    {
        Mail::fake();
        $sighting = $this->notifiedSighting();

        app(SightingAlertMailer::class)->queue($sighting);

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
        $this->assertNull($sighting->fresh()->emailed_at);
    }

    public function test_the_first_sighting_emails_the_owner_at_once(): void
    {
        Mail::fake();
        $sighting = $this->notifiedSighting(withEmailNotifications: true);

        app(SightingAlertMailer::class)->queue($sighting);

        $this->assertSightingMailTo($sighting->lostPet->user->email, 1);
        $this->assertNotNull($sighting->fresh()->emailed_at);
    }

    public function test_the_essential_emails_grant_is_enough_for_a_sighting_alert(): void
    {
        Mail::fake();
        $lostPet = LostPet::factory()->create(['status' => PostStatus::ACTIVE->value]);
        $sighting = $this->notifiedSighting(lostPet: $lostPet);

        app(SightingAlertMailer::class)->queue($sighting);

        $this->assertSightingMailTo($lostPet->user->email, 1);
    }

    public function test_an_owner_without_account_is_emailed_at_the_contact_address(): void
    {
        Mail::fake();
        $sighting = $this->notifiedSighting(lostAttributes: ['user_id' => null], withEmailNotifications: true);

        app(SightingAlertMailer::class)->queue($sighting);

        $this->assertSightingMailTo(strtolower($sighting->lostPet->contact->email), 1);
    }

    public function test_sightings_within_the_window_are_bundled_into_one_follow_up(): void
    {
        Mail::fake();
        Queue::fake([SendSightingAlertDigestJob::class]);

        $first = $this->notifiedSighting(withEmailNotifications: true);
        app(SightingAlertMailer::class)->queue($first);

        $second = $this->notifiedSighting(lostPet: $first->lostPet);
        $third = $this->notifiedSighting(lostPet: $first->lostPet);
        app(SightingAlertMailer::class)->queue($second);
        app(SightingAlertMailer::class)->queue($third);

        $this->assertSightingMailTo($first->lostPet->user->email, 1);
        Queue::assertPushed(SendSightingAlertDigestJob::class);
        $this->assertNull($second->fresh()->emailed_at);

        $this->travel(SightingAlertMailer::THROTTLE_MINUTES + 1)->minutes();
        $this->assertSame(2, app(SightingAlertMailer::class)->sendPending($first->lostPet));

        Mail::assertSent(SightingMatchAlert::class, fn (SightingMatchAlert $mail): bool => $mail->sightings->count() === 2);
    }

    public function test_the_alert_email_renders_each_sighting(): void
    {
        $sighting = $this->notifiedSighting(['alert_reason' => MatchAlertReason::Photo->value, 'photo_score' => 0.87]);

        $html = (new SightingMatchAlert($sighting->lostPet, new EloquentCollection([$sighting])))->render();

        $this->assertStringContainsString(route('pet.sightseeings.show', $sighting->id), $html);
        $this->assertStringContainsString('fotos 87%', $html);
    }

    public function test_a_new_sighting_is_crossed_against_nearby_lost_pets_at_once(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $seenPet = $this->seenPetAt(-34.61, -58.41);
        $farLostPet = $this->lostPetAt(-31.42, -64.18);

        ScanSightingsForPostJob::dispatchSync($seenPet);

        $this->assertDatabaseHas('pet_sightseeings', ['lost_pet_id' => $lostPet->id, 'seen_pet_id' => $seenPet->id]);
        $this->assertDatabaseMissing('pet_sightseeings', ['lost_pet_id' => $farLostPet->id]);
    }

    public function test_a_sighting_from_before_the_loss_is_not_crossed(): void
    {
        $this->lostPetAt(-34.60, -58.40, ['lost_at' => now()->subHour()]);
        $seenPet = $this->seenPetAt(-34.61, -58.41, ['seen_at' => now()->subDays(2)]);

        ScanSightingsForPostJob::dispatchSync($seenPet);

        $this->assertDatabaseCount('pet_sightseeings', 0);
    }

    public function test_a_lost_post_that_failed_geocoding_is_skipped(): void
    {
        $this->seenPetAt(-34.61, -58.41);
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $lostPet->location->update(['lat' => null, 'lng' => null]);

        ScanSightingsForPostJob::dispatchSync($lostPet->fresh());

        $this->assertDatabaseCount('pet_sightseeings', 0);
    }

    public function test_activating_a_lost_post_queues_a_targeted_scan(): void
    {
        Queue::fake([ScanSightingsForPostJob::class]);
        $lostPet = LostPet::factory()->create();

        event(new LostPostActivated($lostPet, 'free'));

        Queue::assertPushed(ScanSightingsForPostJob::class, fn (ScanSightingsForPostJob $job): bool => $job->post->is($lostPet));
    }

    public function test_completing_ai_attributes_rescans_the_post(): void
    {
        Queue::fake([ScanSightingsForPostJob::class]);
        config(['biz.pet_attributes.ai_enabled' => false]);
        $seenPet = SeenPet::factory()->create();

        (new CompletePetAttributesJob($seenPet->petable))->handle(app(CompletePetAttributes::class));

        Queue::assertPushed(ScanSightingsForPostJob::class, fn (ScanSightingsForPostJob $job): bool => $job->post->is($seenPet));
    }

    public function test_the_lost_pet_page_lists_possible_sightings_urgent_first(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $old = $this->sightingFor($lostPet, 85, now()->subDays(10));
        $fresh = $this->sightingFor($lostPet, 85, now()->subHour());
        $votedDown = $this->sightingFor($lostPet, 90, now()->subHour(), ['votes_balance' => -1]);
        $weak = $this->sightingFor($lostPet, 30, now()->subHour());

        $component = new SightingDeck($lostPet->petable);

        $this->assertSame([$fresh->id, $old->id], $component->sightings->pluck('id')->all());

        $this->get(route('pet.profile', $lostPet->petable))
            ->assertOk()
            ->assertSee('Avistajes posibles')
            ->assertSee('URGENTE')
            ->assertSee(route('pet.sightseeings.show', $fresh->id), false)
            ->assertDontSee(route('pet.sightseeings.show', $votedDown->id), false)
            ->assertDontSee(route('pet.sightseeings.show', $weak->id), false);
    }

    public function test_the_lost_pet_page_caps_sightings_keeping_the_freshest(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $stale = $this->sightingFor($lostPet, 85, now()->subDays(30));
        foreach (range(1, SightingDeck::LIMIT) as $hoursAgo) {
            $this->sightingFor($lostPet, 85, now()->subHours($hoursAgo));
        }

        $component = new SightingDeck($lostPet->petable);

        $this->assertCount(SightingDeck::LIMIT, $component->sightings);
        $this->assertNotContains($stale->id, $component->sightings->pluck('id'));
        $this->assertSame(SightingDeck::LIMIT + 1, $component->total);
    }

    public function test_the_lost_pet_page_only_loads_photo_scores_for_this_pet(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $sighting = $this->sightingFor($lostPet, 85, now()->subHour());
        foreach ([$lostPet, $this->lostPetAt(-34.60, -58.40)] as $index => $scoredFor) {
            PetPhotoSimilarity::create([
                'lost_pet_id' => $scoredFor->id,
                'counterpart_type' => $sighting->seenPet->getMorphClass(),
                'counterpart_id' => $sighting->seen_pet_id,
                'model' => 'gemini-embedding-2',
                'score' => $index === 0 ? 0.5 : 0.9,
            ]);
        }

        $loaded = (new SightingDeck($lostPet->petable))->sightings->sole();

        $this->assertCount(1, $loaded->counterpartPhotoSimilarities);
        $this->assertEqualsWithDelta(0.5, $loaded->photoSimilarityScore(), 0.0001);
    }

    public function test_the_lost_pet_page_reflects_the_viewers_votes(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $up = $this->sightingFor($lostPet, 85, now()->subHour());
        $down = $this->sightingFor($lostPet, 85, now()->subHours(2));
        $untouched = $this->sightingFor($lostPet, 85, now()->subHours(3));
        $viewer = User::factory()->create();
        $viewer->upVote($up);
        $viewer->downVote($down);
        // Keeps the down-voted card at a balance of 0, still on the deck.
        User::factory()->create()->upVote($down);
        User::factory()->create()->upVote($untouched);

        $this->actingAs($viewer);
        $component = new SightingDeck($lostPet->fresh()->petable);

        $this->assertSame([$up->id => 'up', $down->id => 'down', $untouched->id => null], $component->votedInit);
    }

    public function test_guests_see_no_votes_on_the_lost_pet_page(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $sighting = $this->sightingFor($lostPet, 85, now()->subHour());
        User::factory()->create()->upVote($sighting);

        $component = new SightingDeck($lostPet->petable);

        $this->assertFalse($component->isAuth);
        $this->assertSame([$sighting->id => null], $component->votedInit);
    }

    public function test_the_lost_pet_page_hides_the_card_without_sightings(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);

        $this->get(route('pet.profile', $lostPet->petable))
            ->assertOk()
            ->assertDontSee('Avistajes posibles');
    }

    public function test_the_family_dashboard_counts_and_lists_possible_sightings(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $this->sightingFor($lostPet, 85, now()->subDays(10));
        $fresh = $this->sightingFor($lostPet, 85, now()->subHour());

        $panel = app(FamilyPanel::class)->for($lostPet->user);

        $stat = collect($panel['stats'])->firstWhere('label', 'Avistajes posibles');
        $this->assertSame('2', $stat['value']);
        $this->assertCount(2, $panel['possibleSightings']);
        $this->assertStringStartsWith('URGENTE', $panel['possibleSightings'][0]['title']);
        $this->assertSame(route('pet.sightseeings.show', $fresh), $panel['possibleSightings'][0]['url']);
    }

    public function test_the_family_dashboard_loads_only_the_freshest_sightings_per_post(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $stale = $this->sightingFor($lostPet, 85, now()->subDays(30));
        foreach (range(1, 5) as $hoursAgo) {
            $this->sightingFor($lostPet, 85, now()->subHours($hoursAgo));
        }

        $panel = app(FamilyPanel::class)->for($lostPet->user);

        $this->assertSame('6', collect($panel['stats'])->firstWhere('label', 'Avistajes posibles')['value']);
        $this->assertCount(5, $panel['possibleSightings']);
        $this->assertNotContains(route('pet.sightseeings.show', $stale), array_column($panel['possibleSightings'], 'url'));
    }

    public function test_the_comparison_report_shows_the_photo_chip(): void
    {
        $lostPet = $this->lostPetAt(-34.60, -58.40);
        $comparison = PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => FoundPet::factory()->create()->id,
            'score' => 800,
            'match' => 85,
            'version' => 6,
            'distance' => 3,
        ]);
        PetPhotoSimilarity::create([
            'lost_pet_id' => $lostPet->id,
            'counterpart_type' => $comparison->foundPet->getMorphClass(),
            'counterpart_id' => $comparison->found_pet_id,
            'model' => 'gemini-embedding-2',
            'score' => 0.93,
        ]);

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('fotos 93%');
    }

    public function test_an_anonymous_quick_sighting_telegram_asks_to_process_it(): void
    {
        $submission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20261115-QS-test',
            'payload' => '{}',
        ]);

        $message = (new NewFormSubmission($submission))->toTelegram(new \stdClass)->toArray();

        $this->assertStringContainsString('requiere procesar', $message['text']);
        $button = json_decode($message['reply_markup'], true)['inline_keyboard'][0][0];
        $this->assertSame(route('admin.quick-sightings.show', $submission), $button['url']);
    }

    public function test_an_urgent_quick_sighting_telegram_says_why(): void
    {
        $submission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20261129-QS-urgent',
            'payload' => json_encode(['pet_injured' => '1', 'can_hold_soon' => '1', 'holder_name' => 'Lucía', 'holder_phone' => '11 5555 1234']),
        ]);

        $text = (new NewFormSubmission($submission))->toTelegram(new \stdClass)->toArray()['text'];

        $this->assertStringContainsString('urgente', $text);
        $this->assertStringContainsString('Está herida', $text);
        $this->assertStringContainsString('Puede retenerla 10 minutos', $text);
        $this->assertStringContainsString('11 5555 1234', $text);
    }

    public function test_a_signed_in_quick_sighting_is_not_flagged(): void
    {
        $submission = FormSubmission::create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'event_id' => '20261115-QS-test2',
            'payload' => '{}',
            'user_id' => User::factory()->create()->id,
        ]);

        $message = (new NewFormSubmission($submission))->toTelegram(new \stdClass)->toArray();

        $this->assertStringNotContainsString('requiere procesar', $message['text']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $lostAttributes
     */
    private function notifiedSighting(array $attributes = [], array $lostAttributes = [], bool $withEmailNotifications = false, ?LostPet $lostPet = null): PetSightseeing
    {
        $factory = $withEmailNotifications ? LostPet::factory() : LostPet::factory();
        $lostPet ??= $factory->create(array_merge(['status' => PostStatus::ACTIVE->value], $lostAttributes));
        $seenPet = SeenPet::factory()->create(['seen_at' => now()->subHour()]);

        return PetSightseeing::create(array_merge([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => $seenPet->id,
            'score' => 900,
            'match' => 90,
            'version' => 6,
            'distance' => 2,
            'notified_at' => now(),
            'alert_reason' => MatchAlertReason::Structural->value,
        ], $attributes))->fresh(['lostPet.user', 'seenPet.user']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sightingFor(LostPet $lostPet, int $match, mixed $seenAt, array $attributes = []): PetSightseeing
    {
        return PetSightseeing::create(array_merge([
            'lost_pet_id' => $lostPet->id,
            'seen_pet_id' => SeenPet::factory()->create(['seen_at' => $seenAt])->id,
            'score' => $match * 10,
            'match' => $match,
            'version' => 6,
            'distance' => 2,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function lostPetAt(float $lat, float $lng, array $attributes = []): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'lost_at' => now()->subDays(2),
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => $lng])->id,
            'petable_id' => Pet::factory()->create(['species' => Species::DOG->value, 'gender' => Gender::MALE->value])->id,
            'petable_type' => Pet::class,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function seenPetAt(float $lat, float $lng, array $attributes = []): SeenPet
    {
        return SeenPet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'gender' => Gender::MALE->value,
            'seen_at' => now()->subHour(),
            'status' => PostStatus::ACTIVE->value,
            'location_id' => Location::factory()->create(['lat' => $lat, 'lng' => $lng])->id,
            'petable_id' => Pet::factory()->create(['species' => Species::DOG->value, 'gender' => Gender::MALE->value])->id,
            'petable_type' => Pet::class,
        ], $attributes));
    }

    private function assertSightingMailTo(string $email, int $times): void
    {
        $sent = collect(Mail::sent(SightingMatchAlert::class))->merge(Mail::queued(SightingMatchAlert::class));

        $this->assertCount($times, $sent->filter(fn (SightingMatchAlert $mail): bool => $mail->hasTo($email)));
    }
}
