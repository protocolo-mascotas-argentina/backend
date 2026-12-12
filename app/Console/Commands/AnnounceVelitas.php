<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Enums\PetPostAbility;
use App\Mail\VelitasLaunchNotice;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use App\Services\Velitas\Velitas;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Tells everyone running an active lost or found post that they can light
 * velitas: a bell for the holder and co-managers, and an email to holders of
 * lost posts that bought email notifications. Run once after switching
 * velitas on; running it again only reaches people who weren't told yet.
 */
class AnnounceVelitas extends Command
{
    protected $signature = 'app:announce-velitas {--dry-run : Count the notices without sending them}';

    protected $description = 'Tell families of active lost and found posts that they can light velitas';

    public function handle(UserNotifier $notifier, Velitas $velitas): int
    {
        if (! $velitas->enabled()) {
            $this->error('Las velitas están apagadas. Encendelas en /admin/sistema/velitas antes de anunciarlas.');

            return self::FAILURE;
        }

        $bells = 0;
        $emails = 0;

        foreach ([LostPet::class, FoundPet::class] as $model) {
            $model::query()
                ->where('status', PostStatus::ACTIVE->value)
                ->whereNotNull('user_id')
                ->with(['user', 'petable', 'coManagers.user'])
                ->chunkById(200, function ($posts) use ($notifier, &$bells, &$emails): void {
                    foreach ($posts as $post) {
                        [$sentBells, $sentEmail] = $this->announce($notifier, $post);
                        $bells += $sentBells;
                        $emails += $sentEmail ? 1 : 0;
                    }
                });
        }

        $this->info(($this->option('dry-run') ? 'Se enviarían ' : 'Enviados: ')."{$bells} avisos en la campanita y {$emails} emails.");

        return self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: bool}
     */
    private function announce(UserNotifier $notifier, LostPet|FoundPet $post): array
    {
        if ($post->petable === null) {
            return [0, false];
        }

        $name = trim((string) $post->pet_name) ?: 'tu mascota';
        $url = route('pet.profile', $post->petable).'?desde=velitas#velitas';
        $bells = 0;
        $holderIsNew = false;

        foreach ($post->managers() as $manager) {
            if ($manager->notifications()->where('data->url', $url)->exists()) {
                continue;
            }

            $holderIsNew = $holderIsNew || $manager->can(PetPostAbility::Own, $post);
            $bells++;

            if (! $this->option('dry-run')) {
                $notifier->send(
                    $manager,
                    NotificationType::PostLifecycle,
                    "Ya podés encender una velita por {$name}",
                    'Dura dos días, le muestra a la comunidad que la búsqueda sigue viva y vuelve a acercar el caso al principio del muro.',
                    $url,
                );
            }
        }

        $holder = $post->user;
        $email = $holderIsNew
            && $post instanceof LostPet
            && $holder instanceof User
            && filled($holder->email);

        if ($email && ! $this->option('dry-run')) {
            Mail::to($holder->email)->queue(new VelitasLaunchNotice($post, $url));
        }

        return [$bells, $email];
    }
}
