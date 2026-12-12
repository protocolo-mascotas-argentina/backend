<?php

namespace App\Services\Velitas;

use App\Enums\NotificationType;
use App\Mail\VelitasWentOut;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostVelita;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the family when the last velita of an active case burns out: a bell
 * for everyone running it, and an email to the holder only when the lost post
 * bought email notifications. A velita that burns out while another one is
 * still lit says nothing; it is stamped once the case actually goes dark.
 */
class NotifyDarkCases
{
    public function __construct(
        private Velitas $velitas,
        private UserNotifier $notifier,
    ) {}

    /**
     * @return int how many cases were announced as dark
     */
    public function handle(): int
    {
        if (! $this->velitas->enabled()) {
            return 0;
        }

        $announced = 0;

        PostVelita::query()
            ->where('burns_out_at', '<=', now())
            ->whereNull('dark_notified_at')
            ->select(['post_type', 'post_id'])
            ->distinct()
            ->get()
            ->each(function (PostVelita $row) use (&$announced): void {
                $announced += $this->settle($row->post_type, $row->post_id) ? 1 : 0;
            });

        return $announced;
    }

    private function settle(string $type, int $id): bool
    {
        $pending = PostVelita::query()
            ->where('post_type', $type)
            ->where('post_id', $id)
            ->where('burns_out_at', '<=', now())
            ->whereNull('dark_notified_at');

        $stillLit = PostVelita::query()
            ->where('post_type', $type)
            ->where('post_id', $id)
            ->lit()
            ->exists();

        if ($stillLit) {
            $pending->update(['dark_notified_at' => now()]);

            return false;
        }

        $post = $type::query()->with(['petable', 'user', 'coManagers.user'])->find($id);

        $pending->update(['dark_notified_at' => now()]);

        if (! ($post instanceof LostPet || $post instanceof FoundPet) || $post->status !== PostStatus::ACTIVE->value || $post->petable === null) {
            return false;
        }

        $this->announce($post);

        return true;
    }

    private function announce(LostPet|FoundPet $post): void
    {
        $name = trim((string) $post->pet_name) ?: 'tu mascota';
        $url = route('pet.profile', $post->petable).'#velitas';

        foreach ($post->managers() as $manager) {
            $this->notifier->send(
                $manager,
                NotificationType::PostLifecycle,
                "Se apagaron las velitas de {$name}",
                "Encendé una nueva para que {$name} encuentre el camino a casa.",
                $url,
            );
        }

        $holder = $post->user;

        if ($post instanceof LostPet && $holder instanceof User && filled($holder->email)) {
            Mail::to($holder->email)->queue(new VelitasWentOut($post));
        }
    }
}
