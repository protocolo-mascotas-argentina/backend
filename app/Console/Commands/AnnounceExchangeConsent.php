<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Enums\PetPostKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use Illuminate\Console\Command;

/**
 * Tells the owners of posts published before the sharing choice existed that
 * their case can reach other search platforms, and where to say no. Run once
 * before the first export; running it again only reaches posts that weren't
 * told yet.
 */
class AnnounceExchangeConsent extends Command
{
    protected $signature = 'app:announce-exchange-consent {--dry-run : Count the bells without sending them}';

    protected $description = 'Bell every owner of a shareable post about MEIDAM-AR Intercambio and how to opt out';

    public function handle(UserNotifier $notifier): int
    {
        $sent = 0;
        $skipped = 0;

        foreach (PetPostKind::cases() as $kind) {
            $kind->modelClass()::query()
                ->sharedWithPartners()
                ->whereNotNull('user_id')
                ->where('updated_at', '>=', now()->subDays((int) config('biz.exchange.window_days')))
                ->with(['user', 'petable'])
                ->chunkById(200, function ($posts) use ($notifier, &$sent, &$skipped): void {
                    foreach ($posts as $post) {
                        $this->announce($notifier, $post) ? $sent++ : $skipped++;
                    }
                });
        }

        $this->info(($this->option('dry-run') ? 'Se enviarían ' : 'Enviados: ').$sent.'. Omitidos (ya avisados, sin usuario o con el aviso desactivado): '.$skipped.'.');

        return self::SUCCESS;
    }

    private function announce(UserNotifier $notifier, LostPet|FoundPet|SeenPet $post): bool
    {
        $user = $post->user;

        if (! $user instanceof User || $post->petable === null) {
            return false;
        }

        $url = route('pet.profile', $post->petable).'#intercambio';

        if ($user->notifications()->where('data->url', $url)->exists()) {
            return false;
        }

        if ($this->option('dry-run')) {
            return true;
        }

        $name = $post->petable->name ?: 'Tu caso';

        return $notifier->send(
            $user,
            NotificationType::PostLifecycle,
            "{$name} puede llegar a otras plataformas",
            'Vamos a compartir la mascota, la zona aproximada y las fotos del animal con otras plataformas de búsqueda. Nunca tus datos de contacto. Si preferís que no, desactivalo desde la publicación.',
            $url,
        );
    }
}
