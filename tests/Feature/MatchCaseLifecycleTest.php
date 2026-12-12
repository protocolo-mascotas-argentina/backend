<?php

namespace Tests\Feature;

use App\Console\Commands\Background\ProcessMatchCases;
use App\Events\PetReunited;
use App\Listeners\CloseMatchCases;
use App\Mail\MatchCaseReminder;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\MatchCaseCloseReason;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ProcessMatchCases::class)]
#[CoversClass(CloseMatchCases::class)]
class MatchCaseLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Permission::findOrCreate('manage posts');

        // These pages build the shareable picture: keep it out of the real storage.
        Storage::fake('public');
    }

    public function test_a_silent_case_gets_one_reminder_and_then_expires(): void
    {
        $matchCase = $this->matchCase();
        $matchCase->forceFill(['notified_at' => now()->subDays(6)])->save();

        $this->artisan('app:process-match-cases')->assertSuccessful();

        Mail::assertSent(MatchCaseReminder::class, 2);
        $this->assertNotNull($matchCase->refresh()->last_reminder_at);

        // A second run must not nag the families again.
        $this->artisan('app:process-match-cases')->assertSuccessful();
        Mail::assertSent(MatchCaseReminder::class, 2);

        $matchCase->forceFill(['expires_at' => now()->subDay()])->save();

        $this->artisan('app:process-match-cases')->assertSuccessful();

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::Expired, $matchCase->state);
        $this->assertSame(MatchCaseCloseReason::Expired, $matchCase->close_reason);
    }

    public function test_a_case_closes_when_one_of_its_posts_leaves_the_active_state(): void
    {
        $matchCase = $this->matchCase();
        $matchCase->lostPet->update(['status' => PostStatus::EXPIRED->value]);

        $this->artisan('app:process-match-cases')->assertSuccessful();

        $matchCase->refresh();

        $this->assertSame(MatchCaseState::Cancelled, $matchCase->state);
        $this->assertSame(MatchCaseCloseReason::PostTerminated, $matchCase->close_reason);
    }

    public function test_a_reunion_reported_elsewhere_closes_the_open_case(): void
    {
        $matchCase = $this->matchCase();

        $foundPet = $matchCase->foundPet;
        $foundPet->update(['status' => PostStatus::REUNITED->value]);

        event(new PetReunited(
            ReunitedPet::factory()->create(),
            null,
            User::factory()->create(),
            [$foundPet],
        ));

        $matchCase->refresh();

        $this->assertFalse($matchCase->isOpen());
        $this->assertSame(MatchCaseCloseReason::PostTerminated, $matchCase->close_reason);
    }

    public function test_a_lone_confirmation_is_handed_to_the_moderators_after_the_grace_period(): void
    {
        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        $matchCase = $this->matchCase();
        $matchCase->forceFill([
            'state' => MatchCaseState::Verifying,
            'awaiting_counterpart_since' => now()->subDays(6),
        ])->save();

        $this->artisan('app:process-match-cases')->assertSuccessful();

        $this->assertDatabaseHas('notifications', ['notifiable_id' => $moderator->id]);

        // The flag is raised once, not on every run.
        $this->artisan('app:process-match-cases')->assertSuccessful();

        $this->assertSame(1, $moderator->notifications()->count());
    }

    private function matchCase(): MatchCase
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com']),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create(['email' => 'encontrado@test.com']),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $matchCase = MatchCase::factory()->create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
        ]);

        foreach ([[MatchCaseRole::Lost, $lostPet], [MatchCaseRole::Found, $foundPet]] as [$role, $post]) {
            MatchCaseParticipant::factory()->create([
                'match_case_id' => $matchCase->id,
                'role' => $role,
                'user_id' => $post->user_id,
                'contact_id' => $post->contact_id,
                'email' => $post->contact?->email,
            ]);
        }

        return $matchCase->load('participants');
    }
}
