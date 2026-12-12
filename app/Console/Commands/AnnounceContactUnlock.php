<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Mail\ContactUnlockNotice;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Tells holders of active lost and found posts kept at privacy level 3 that a
 * confirmed match now sees their contact details. Run once at release;
 * running it again only reaches posts that weren't told yet.
 */
class AnnounceContactUnlock extends Command
{
    protected $signature = 'app:announce-contact-unlock {--dry-run : Count the notices without sending them}';

    protected $description = 'Bell and email holders of team-only posts that confirmed matches can now see their contact';

    public function handle(UserNotifier $notifier): int
    {
        $sent = 0;
        $skipped = 0;

        foreach ([LostPet::class, FoundPet::class] as $model) {
            $model::query()
                ->where('status', PostStatus::ACTIVE->value)
                ->where('privacy_level', 3)
                ->whereNotNull('user_id')
                ->with(['user', 'petable'])
                ->chunkById(200, function ($posts) use ($notifier, &$sent, &$skipped): void {
                    foreach ($posts as $post) {
                        $this->announce($notifier, $post) ? $sent++ : $skipped++;
                    }
                });
        }

        $this->info(($this->option('dry-run') ? 'Se enviarían ' : 'Enviados: ').$sent.'. Omitidos (ya avisados, sin usuario o sin ficha): '.$skipped.'.');

        return self::SUCCESS;
    }

    private function announce(UserNotifier $notifier, LostPet|FoundPet $post): bool
    {
        $user = $post->user;

        if (! $user instanceof User || $post->petable === null) {
            return false;
        }

        $url = route('pet.profile', $post->petable).'#contacto';

        if ($user->notifications()->where('data->url', $url)->exists()) {
            return false;
        }

        if ($this->option('dry-run')) {
            return true;
        }

        $name = $post->petable->name ?: 'Tu mascota';

        $notifier->send(
            $user,
            NotificationType::PostLifecycle,
            "Los avisos muy parecidos al de {$name} ya pueden ver tus datos",
            'Tus datos siguen ocultos en el aviso, pero si otra familia tiene un aviso muy parecido y la comunidad lo confirma, ustedes dos se ven los datos con un clic.',
            $url,
        );

        if (filled($user->email)) {
            Mail::to($user->email)->queue(new ContactUnlockNotice($post));
        }

        return true;
    }
}
