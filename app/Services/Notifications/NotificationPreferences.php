<?php

namespace App\Services\Notifications;

use App\Enums\NotificationType;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Resolves the user's per-type choices. Everything is enabled and unmuted by
 * default, so only deviations from that are ever stored.
 */
class NotificationPreferences
{
    /**
     * @return Collection<string, NotificationPreference>
     */
    public function for(User $user): Collection
    {
        return $user->notificationPreferences()
            ->get()
            ->keyBy(fn (NotificationPreference $preference): string => $preference->type->value);
    }

    /**
     * Disabled types are never written to the database in the first place.
     */
    public function allows(User $user, NotificationType $type): bool
    {
        $preference = $this->preference($user, $type);

        return $preference instanceof NotificationPreference ? $preference->enabled : true;
    }

    /**
     * Muted types stay in the list but never light up the red dot.
     */
    public function isMuted(User $user, NotificationType $type): bool
    {
        $preference = $this->preference($user, $type);

        return $preference instanceof NotificationPreference ? $preference->muted : false;
    }

    private function preference(User $user, NotificationType $type): ?NotificationPreference
    {
        $preferences = $this->for($user)->all();

        return $preferences[$type->value] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public function mutedTypeValues(User $user): array
    {
        return $this->for($user)
            ->filter(fn (NotificationPreference $preference): bool => $preference->muted)
            ->keys()
            ->all();
    }

    /**
     * Read in a single query: the bell polls this, so one lookup per type adds up.
     *
     * @return array<int, string>
     */
    public function disabledTypeValues(User $user): array
    {
        return $this->for($user)
            ->reject(fn (NotificationPreference $preference): bool => $preference->enabled)
            ->keys()
            ->all();
    }

    /**
     * Whether a push copy should go out for this type. A type disabled or
     * muted on the bell never pushes; otherwise the push switch decides, and
     * an unset switch falls back to the type's own default.
     */
    public function wantsPush(User $user, NotificationType $type): bool
    {
        $preference = $this->preference($user, $type);

        if ($type->pushFollowsBell() && $preference instanceof NotificationPreference) {
            if (! $preference->enabled || $preference->muted) {
                return false;
            }
        }

        return $preference->push ?? $type->pushesByDefault();
    }

    /**
     * Persist the panel's choices. Types left at the default (enabled, unmuted,
     * push as the type decides) drop their row so defaults keep applying if new
     * types appear later. Types the panel never showed are not part of the
     * payload and stay untouched; a missing `push` key keeps the stored one.
     *
     * @param  array<string, array{enabled?: bool, muted?: bool, push?: bool}>  $choices
     */
    public function sync(User $user, array $choices): void
    {
        $current = $this->for($user);

        foreach (NotificationType::cases() as $type) {
            if (! array_key_exists($type->value, $choices)) {
                continue;
            }

            $choice = $choices[$type->value];
            $enabled = (bool) ($choice['enabled'] ?? false);
            $muted = (bool) ($choice['muted'] ?? false);
            $push = array_key_exists('push', $choice)
                ? ((bool) $choice['push'] === $type->pushesByDefault() ? null : (bool) $choice['push'])
                : $current->get($type->value)?->push;

            if ($enabled && ! $muted && $push === null) {
                $user->notificationPreferences()->where('type', $type->value)->delete();

                continue;
            }

            $user->notificationPreferences()->updateOrCreate(
                ['type' => $type->value],
                ['enabled' => $enabled, 'muted' => $muted, 'push' => $push],
            );
        }
    }
}
