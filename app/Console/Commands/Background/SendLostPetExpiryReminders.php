<?php

namespace App\Console\Commands\Background;

use App\Enums\NotificationType;
use App\Mail\LostPetExpiryReminder;
use App\Models\LostPet;
use App\Services\Mail\OutboundMail;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class SendLostPetExpiryReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-lost-pet-expiry-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send email reminders to users with expired lost pet posts (0-15 days)';

    public function __construct(private readonly UserNotifier $notifier)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting lost pet expiry reminder email process...');

        $lostPetsCount = $this->processLostPets();

        $this->info("Sent {$lostPetsCount} expiry reminder emails to lost pet posts");

        return self::SUCCESS;
    }

    protected function processLostPets(): int
    {
        $eligiblePosts = LostPet::query()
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

    protected function sendReminder(LostPet $post): void
    {
        $user = $post->user;
        $contactName = $user->name ?? $post->contact->firstname ?? 'Usuario';
        $daysExpired = abs(now()->diffInDays($post->expires_at, false));

        // Generate signed URLs valid for 30 days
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

        $reunitedUrl = route('pet.action.reunited.create', ['pet' => $post->petable_id]);

        OutboundMail::send(
            new LostPetExpiryReminder(
                post: $post,
                contactName: $contactName,
                renewUrl: $renewUrl,
                desistUrl: $desistUrl,
                reunitedUrl: $reunitedUrl,
                daysExpired: $daysExpired
            ),
            $user->email
        );

        $this->notifier->send(
            $user,
            NotificationType::PostLifecycle,
            'Tu publicación venció',
            'Renovala para que siga apareciendo en las búsquedas, o contanos si ya hubo novedades.',
            $renewUrl,
        );

        // Mark reminder as sent
        $post->update(['expiry_reminder_sent_at' => now()]);

        $this->line("Sent reminder for lost pet post #{$post->id} to {$user->email}");
    }
}
