<?php

namespace App\Console\Commands\Testing;

use App\Mail\LostPetExpiryReminder;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class SendReminderToPost extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-reminder-to-lost-pet
                            {pet-id : The Pet ID}
                            {--force : Force sending even if reminder was already sent}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manually send an expiry reminder to a specific lost pet by Pet ID (with debounce check)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $petId = $this->argument('pet-id');
        $force = $this->option('force');

        $this->info("Looking for Pet #{$petId}...");

        // Find the pet
        $pet = Pet::find($petId);

        if (! $pet) {
            $this->error('✗ Pet not found!');

            return self::FAILURE;
        }

        // Find the lost pet post
        $post = $pet->lostPet()->with(['user', 'petable', 'contact'])->first();

        if (! $post) {
            $this->error('✗ This pet does not have a lost pet post!');

            return self::FAILURE;
        }

        $this->info("✓ Found lost pet post: {$post->pet_name} (Pet ID: {$pet->id}, Post ID: {$post->id})");

        // Check eligibility
        $eligibilityCheck = $this->checkEligibility($post, $force);

        if (! $eligibilityCheck['eligible']) {
            $this->error("✗ Post is not eligible: {$eligibilityCheck['reason']}");

            return self::FAILURE;
        }

        if ($eligibilityCheck['warnings']) {
            foreach ($eligibilityCheck['warnings'] as $warning) {
                $this->warn("⚠ {$warning}");
            }
        }

        // Send the reminder
        $this->sendReminder($post);

        $this->info('✓ Reminder email sent successfully!');
        $this->line('');
        $this->line('Check Mailpit at: http://localhost:8025');
        $this->line("Sent to: {$post->user->email}");

        return self::SUCCESS;
    }

    protected function checkEligibility(LostPet $post, bool $force): array
    {
        $warnings = [];

        // Check if user has email
        if (! $post->user || ! $post->user->email) {
            return [
                'eligible' => false,
                'reason' => 'User has no email address',
                'warnings' => [],
            ];
        }

        // Check if reminder was already sent (debounce check)
        if ($post->expiry_reminder_sent_at && ! $force) {
            return [
                'eligible' => false,
                'reason' => "Reminder already sent on {$post->expiry_reminder_sent_at->format('Y-m-d H:i:s')}. Use --force to override.",
                'warnings' => [],
            ];
        }

        if ($post->expiry_reminder_sent_at && $force) {
            $warnings[] = "Forcing send even though reminder was already sent on {$post->expiry_reminder_sent_at->format('Y-m-d H:i:s')}";
        }

        // Check if post is active (normal state for expired posts waiting for reminder)
        if ($post->status !== PostStatus::ACTIVE->value) {
            $warnings[] = "Post status is '{$post->status}' (not ACTIVE). Sending anyway...";
        }

        // Check if expires_at is set
        if (! $post->expires_at) {
            $warnings[] = 'Post has no expiry date set. Sending anyway...';
        } else {
            $daysAgo = now()->diffInDays($post->expires_at, false);
            if ($daysAgo > 0) {
                $warnings[] = "Post expires in the future ({$post->expires_at->format('Y-m-d')}). Sending anyway...";
            } elseif (abs($daysAgo) > 15) {
                $warnings[] = "Post expired more than 15 days ago ({$post->expires_at->format('Y-m-d')}). Sending anyway...";
            }
        }

        return [
            'eligible' => true,
            'reason' => null,
            'warnings' => $warnings,
        ];
    }

    protected function sendReminder(LostPet $post): void
    {
        $user = $post->user;
        $contactName = $user->name ?? $post->contact->firstname ?? 'Usuario';
        $daysExpired = $post->expires_at ? abs(now()->diffInDays($post->expires_at, false)) : 7;

        // Generate signed URLs
        $renewUrl = URL::temporarySignedRoute(
            'lost-pet.renew',
            now()->addDays(30),
            ['pet' => $post->petable_id]
        );

        $desistUrl = URL::temporarySignedRoute(
            'lost-pet.desist',
            now()->addDays(30),
            ['pet' => $post->petable_id]
        );

        OutboundMail::send(
            new LostPetExpiryReminder(
                post: $post,
                contactName: $contactName,
                renewUrl: $renewUrl,
                desistUrl: $desistUrl,
                daysExpired: $daysExpired
            ),
            $user->email
        );

        // Mark reminder as sent
        $post->update(['expiry_reminder_sent_at' => now()]);

        $this->line("Sent reminder for lost pet post #{$post->id} to {$user->email}");
    }
}
