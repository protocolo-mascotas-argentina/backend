<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Mail\MatchCaseInvitation;
use App\Mail\MatchCaseWhatsappGroup;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\MatchCase\MatchCaseGate;
use App\Services\MatchCase\MatchCaseNotifier;
use App\Settings\MatchingSettings;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Coincidence emails used to be an ad-hoc admin button on the comparison page.
 * They now belong to the case: opening one notifies both families, and every
 * later message rides the same path.
 */
#[CoversClass(MatchCaseNotifier::class)]
class ComparisonNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Permission::findOrCreate('manage posts');

        app(MatchingSettings::class)->fill(['matchThreshold' => 80])->save();
    }

    public function test_opening_a_case_emails_both_families_and_rings_the_bell(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 2);

        $matchCase = app(MatchCaseGate::class)->promoteIfEligible($comparison);

        Mail::assertSent(MatchCaseInvitation::class, 2);

        $lostUser = $matchCase->participantFor(MatchCaseRole::Lost)->user;

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $lostUser->id,
        ]);

        $this->assertSame(
            NotificationType::MatchDetected->value,
            $lostUser->notifications()->first()->data['type'],
        );
    }

    public function test_a_post_stops_emailing_once_it_hit_its_daily_cap(): void
    {
        config(['biz.match_cases.daily_email_cap' => 1]);

        $lostPet = $this->lostPet();

        foreach (range(1, 2) as $ignored) {
            $comparison = $this->comparison($lostPet);
            $this->voteUp($comparison, 2);
            app(MatchCaseGate::class)->promoteIfEligible($comparison);
        }

        $this->assertSame(2, MatchCase::count());

        // The second case only reaches the found side: the lost post is capped.
        Mail::assertSent(MatchCaseInvitation::class, 3);
    }

    public function test_a_family_without_an_account_is_emailed_and_handed_to_the_moderators(): void
    {
        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        $comparison = $this->comparison(lostHasAccount: false);
        $this->voteUp($comparison, 2);

        $matchCase = app(MatchCaseGate::class)->promoteIfEligible($comparison);

        Mail::assertSent(MatchCaseInvitation::class, fn (MatchCaseInvitation $mail): bool => $mail->hasTo('perdido@test.com'));

        $this->assertSame(
            NotificationType::MatchCaseUpdate->value,
            $moderator->notifications()->first()->data['type'],
        );

        $this->assertNull($matchCase->participantFor(MatchCaseRole::Lost)->user_id);
    }

    public function test_saving_the_whatsapp_group_sends_it_to_both_families(): void
    {
        $comparison = $this->comparison();
        $this->voteUp($comparison, 2);
        $matchCase = app(MatchCaseGate::class)->promoteIfEligible($comparison);

        $moderator = User::factory()->create(['email_verified_at' => now()]);
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)
            ->from(route('admin.match-cases.show', $matchCase))
            ->post(route('admin.match-cases.whatsapp', $matchCase), [
                'whatsapp_group_url' => 'https://chat.whatsapp.com/ABC123',
            ])
            ->assertRedirect(route('admin.match-cases.show', $matchCase));

        Mail::assertSent(MatchCaseWhatsappGroup::class, 2);

        $this->assertNotNull($matchCase->refresh()->whatsapp_group_sent_at);
    }

    private function lostPet(bool $withAccount = true): LostPet
    {
        return LostPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com']),
            'user_id' => $withAccount ? User::factory() : null,
            'status' => PostStatus::ACTIVE->value,
        ]);
    }

    private function comparison(?LostPet $lostPet = null, bool $lostHasAccount = true): PetComparison
    {
        $lostPet ??= $this->lostPet($lostHasAccount);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'encontrado@test.com']),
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

    private function voteUp(PetComparison $comparison, int $times): void
    {
        foreach (range(1, $times) as $ignored) {
            User::factory()->create()->upVote($comparison);
        }
    }
}
