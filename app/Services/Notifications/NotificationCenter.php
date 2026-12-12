<?php

namespace App\Services\Notifications;

use App\Enums\NotificationType;
use App\Models\GeneralNotification;
use App\Models\User;
use App\Services\Inbox\Inbox;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Merges the two sources of bell notifications into a single feed: personal
 * ones addressed to the user, and general ones shared by the whole community.
 */
class NotificationCenter
{
    public const GENERAL_PREFIX = 'general:';

    public function __construct(
        private readonly NotificationPreferences $preferences,
        private readonly Inbox $inbox,
    ) {}

    /**
     * @return Collection<int, NotificationItem>
     */
    public function feed(User $user, int $limit = 15): Collection
    {
        return $this->personalItems($user, $limit)
            ->concat($this->generalItems($user, $limit))
            ->sortByDesc(fn (NotificationItem $item): int => $item->createdAt->getTimestamp())
            ->take($limit)
            ->values();
    }

    /**
     * Unread items the user has not muted. Muted types stay visible in the list
     * but must never light the red dot.
     */
    public function unreadCount(User $user): int
    {
        $muted = $this->preferences->mutedTypeValues($user);

        $personal = $this->personalQuery($user)
            ->whereNull('read_at')
            ->get()
            ->reject(fn (DatabaseNotification $notification): bool => in_array($this->typeValue($notification), $muted, true))
            ->count();

        $general = $this->generalQuery($user)
            ->whereNotIn('type', $muted)
            ->whereDoesntHave('reads', fn ($query) => $query->where('user_id', $user->id))
            ->count();

        return $personal + $general;
    }

    /**
     * The inbox count rides along so the envelope next to the bell never needs
     * a poller of its own.
     *
     * @return array{unread_count: int, unread_threads: int, items: array<int, array<string, mixed>>}
     */
    public function summary(User $user, int $limit = 15): array
    {
        return [
            'unread_count' => $this->unreadCount($user),
            'unread_threads' => $this->inbox->unreadThreadCount($user),
            'items' => $this->feed($user, $limit)
                ->map(fn (NotificationItem $item): array => $item->toArray())
                ->all(),
        ];
    }

    /**
     * @return bool Whether the id matched something the user may read.
     */
    public function markRead(User $user, string $id): bool
    {
        if (Str::startsWith($id, self::GENERAL_PREFIX)) {
            $generalId = (int) Str::after($id, self::GENERAL_PREFIX);

            $notification = $this->generalQuery($user)->find($generalId);

            if ($notification === null) {
                return false;
            }

            $this->markGeneralRead($user, [$notification->id]);

            return true;
        }

        $notification = $this->personalQuery($user)->find($id);

        if ($notification === null) {
            return false;
        }

        $notification->markAsRead();

        return true;
    }

    public function markAllRead(User $user): void
    {
        $this->personalQuery($user)->whereNull('read_at')->update(['read_at' => now()]);

        $unreadGeneralIds = $this->generalQuery($user)
            ->whereDoesntHave('reads', fn ($query) => $query->where('user_id', $user->id))
            ->pluck('id')
            ->all();

        $this->markGeneralRead($user, $unreadGeneralIds);
    }

    /**
     * @return Collection<int, NotificationItem>
     */
    private function personalItems(User $user, int $limit): Collection
    {
        return $this->personalQuery($user)
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function (DatabaseNotification $notification): ?NotificationItem {
                $type = NotificationType::tryFrom($this->typeValue($notification) ?? '');

                if ($type === null) {
                    return null;
                }

                return new NotificationItem(
                    id: $notification->id,
                    type: $type,
                    title: (string) ($notification->data['title'] ?? ''),
                    body: $notification->data['body'] ?? null,
                    url: $notification->data['url'] ?? null,
                    createdAt: $notification->created_at,
                    isRead: $notification->read_at !== null,
                    isGeneral: false,
                );
            })
            ->filter()
            ->values()
            ->toBase();
    }

    /**
     * @return Collection<int, NotificationItem>
     */
    private function generalItems(User $user, int $limit): Collection
    {
        return $this->generalQuery($user)
            ->with(['reads' => fn ($query) => $query->where('user_id', $user->id)])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get()
            ->map(fn (GeneralNotification $notification): NotificationItem => new NotificationItem(
                id: self::GENERAL_PREFIX.$notification->id,
                type: $notification->type,
                title: $notification->title,
                body: $notification->body,
                url: $notification->url,
                createdAt: $notification->published_at,
                isRead: $notification->reads->isNotEmpty(),
                isGeneral: true,
            ))
            ->values()
            ->toBase();
    }

    private function personalQuery(User $user)
    {
        return $user->notifications()->getQuery();
    }

    private function generalQuery(User $user)
    {
        $disabled = $this->preferences->disabledTypeValues($user);

        return GeneralNotification::query()
            ->visible()
            ->forUser($user)
            ->whereNotIn('type', $disabled);
    }

    /**
     * @param  array<int, int>  $notificationIds
     */
    private function markGeneralRead(User $user, array $notificationIds): void
    {
        foreach ($notificationIds as $notificationId) {
            $user->generalNotificationReads()->firstOrCreate(
                ['general_notification_id' => $notificationId],
                ['read_at' => now()],
            );
        }
    }

    private function typeValue(DatabaseNotification $notification): ?string
    {
        $value = $notification->data['type'] ?? null;

        return is_string($value) ? $value : null;
    }
}
