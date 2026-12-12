<?php

namespace App\Console\Commands\Background;

use App\Mail\FoundPetExpiryReminder;
use App\Models\FoundPet;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class SendFoundPetExpiryReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-found-pet-expiry-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send email reminders to users with expired found pet posts (0-15 days)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting found pet expiry reminder email process...');

        $foundPetsCount = $this->processFoundPets();

        $this->info("Sent {$foundPetsCount} expiry reminder emails to found pet posts");

        return self::SUCCESS;
    }

    protected function processFoundPets(): int
    {
        $eligiblePosts = FoundPet::query()
            ->with(['user', 'petable', 'contact'])
            ->where('status', PostStatus::ACTIVE->value)
            ->whereNotNull('expires_at')
            ->whereNull('expiry_reminder_sent_at')
            ->whereDate('expires_at', '>=', now()->subDays(15))
            ->whereDate('expires_at', '<', now())
            ->whereHas('user', function ($query) {
                $query->whereNotNull('email');
            })
            ->get();

        $count = 0;

        foreach ($eligiblePosts as $post) {
            $this->sendReminder($post);
            $count++;
        }

        return $count;
    }

    protected function sendReminder(FoundPet $post): void
    {
        $user = $post->user;
        $contactName = $user->name ?? $post->contact->firstname ?? 'Usuario';
        $daysExpired = abs(now()->diffInDays($post->expires_at, false));

        // Generate signed URLs valid for 30 days
        $renewUrl = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $post->petable_id]
        );

        $adoptedUrl = URL::temporarySignedRoute(
            'found-pet.adopted',
            now()->addDays(30),
            ['pet' => $post->petable_id]
        );

        $reunitedUrl = route('pet.action.reunited.create', ['pet' => $post->petable_id]);

        OutboundMail::send(
            new FoundPetExpiryReminder(
                post: $post,
                contactName: $contactName,
                renewUrl: $renewUrl,
                adoptedUrl: $adoptedUrl,
                reunitedUrl: $reunitedUrl,
                daysExpired: $daysExpired
            ),
            $user->email
        );

        // Mark reminder as sent
        $post->update(['expiry_reminder_sent_at' => now()]);

        $this->line("Sent reminder for found pet post #{$post->id} to {$user->email}");
    }
}
