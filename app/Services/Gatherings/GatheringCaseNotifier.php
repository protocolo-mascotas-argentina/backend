<?php

namespace App\Services\Gatherings;

use App\Enums\NotificationType;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use Illuminate\Support\Collection;

/**
 * Rings the bell of the admins of every gathering actively helping with a
 * lost or found case, so they hear what the family did without watching the
 * post. Bodies never carry the family's free text or contact details.
 */
class GatheringCaseNotifier
{
    public function __construct(private readonly UserNotifier $notifier) {}

    /**
     * Admins of the gatherings with an active assignment on the post, each
     * once, whoever is in `$except` left out.
     *
     * @param  array<int, int>  $except  user ids
     * @return Collection<int, User>
     */
    public function adminsOf(LostPet|FoundPet $post, array $except = []): Collection
    {
        return $post->activeGatherings()
            ->where('gatherings.is_active', true)
            ->with('admins')
            ->get()
            ->flatMap(fn (Gathering $gathering): Collection => $gathering->admins)
            ->unique('id')
            ->reject(fn (User $admin): bool => in_array($admin->id, $except, true))
            ->values();
    }

    /**
     * @param  array<int, int>  $except  user ids already told through another path
     * @return array<int, int> ids of the admins that were addressed
     */
    public function notify(LostPet|FoundPet $post, string $title, ?string $body = null, array $except = []): array
    {
        $admins = $this->adminsOf($post, $except);
        $url = route('pet.profile', $post->petable_id);

        foreach ($admins as $admin) {
            $this->notifier->send($admin, NotificationType::Gathering, $title, $body, $url);
        }

        return $admins->pluck('id')->all();
    }

    public static function petName(LostPet|FoundPet $post): string
    {
        $name = trim((string) ($post->petable->name ?? $post->pet_name ?? ''));

        return $name !== '' ? $name : 'la mascota';
    }
}
