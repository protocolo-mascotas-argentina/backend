<?php

namespace App\Services\Reputation;

use App\Enums\NotificationType;
use App\Enums\ReputationLevel;
use App\Enums\ReputationSignal;
use App\Mail\ReputationRestrictedNotice;
use App\Models\ReputationEvent;
use App\Models\ReputationPin;
use App\Models\User;
use App\Notifications\ReputationRestrictedTelegram;
use App\Services\Mail\OutboundMail;
use App\Services\Notifications\UserNotifier;
use App\Settings\ReputationSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * The only way an account's reputation changes. Automatic signals are synced
 * from their source rows; staff add, void and pin through here; every change
 * ends in `refresh()`, which caches the level and the internal score on
 * `users` (the score only orders lists, it is never shown) and tells the
 * person when it matters.
 */
class ReputationLedger
{
    public const SOURCE_GONE = 'El registro que lo respaldaba ya no existe.';

    public function __construct(
        private ReputationCollector $collector,
        private ReputationScorer $scorer,
        private ReputationSettings $settings,
        private UserNotifier $notifier,
    ) {}

    /**
     * Brings the automatic events of these accounts in line with their source
     * rows, then recalculates each level.
     *
     * @param  array<int, int>  $userIds
     */
    public function rebuild(array $userIds, bool $notify = true): void
    {
        $drafts = $this->collector->collect($userIds);

        $existing = ReputationEvent::query()
            ->whereIn('user_id', $userIds)
            ->whereIn('signal', array_map(fn (ReputationSignal $signal): string => $signal->value, $this->automaticSignals()))
            ->get()
            ->groupBy('user_id');

        foreach ($drafts as $userId => $userDrafts) {
            $this->syncUser($userId, $userDrafts, $existing->get($userId, collect())->keyBy(fn (ReputationEvent $event): string => $event->sourceKey()));
        }

        User::query()->whereIn('id', $userIds)->each(fn (User $user) => $this->refresh($user, $notify));
    }

    public function rebuildUser(User $user, bool $notify = true): void
    {
        $this->rebuild([$user->id], $notify);
    }

    /**
     * Records a signal decided by staff.
     */
    public function record(
        User $user,
        ReputationSignal $signal,
        User $actor,
        string $reason,
        ?int $weight = null,
        ?Model $source = null,
        bool $permanent = false,
    ): ReputationEvent {
        $event = $user->reputationEvents()->create([
            'signal' => $signal,
            'weight' => $signal->hasCustomWeight() ? $weight : null,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'actor_id' => $actor->id,
            'reason' => $reason,
            'occurred_at' => now(),
            'expires_at' => $signal === ReputationSignal::CommunityActive ? now()->addMonths($this->settings->communityActiveMonths) : null,
            'permanent' => $permanent && $signal->isNegative(),
        ]);

        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->withProperties(['type' => $signal->isNegative() ? 'warning' : 'info', 'signal' => $signal->value, 'reason' => $reason, 'reputation_event_id' => $event->id])
            ->log('registró en la reputación: '.$signal->label());

        $this->refresh($user);

        return $event;
    }

    public function void(ReputationEvent $event, User $actor, string $reason): void
    {
        $event->update(['voided_at' => now(), 'voided_by' => $actor->id, 'void_reason' => $reason]);

        activity()
            ->causedBy($actor)
            ->performedOn($event->user)
            ->withProperties(['type' => 'info', 'signal' => $event->signal->value, 'reason' => $reason, 'reputation_event_id' => $event->id])
            ->log('anuló en la reputación: '.$event->signal->label());

        $this->refresh($event->user);
    }

    public function pin(User $user, ReputationLevel $level, User $actor, string $reason, ?Carbon $expiresAt = null): void
    {
        ReputationPin::query()->updateOrCreate(['user_id' => $user->id], [
            'level' => $level,
            'reason' => $reason,
            'pinned_by' => $actor->id,
            'expires_at' => $expiresAt,
        ]);

        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->withProperties(['type' => 'warning', 'level' => $level->value, 'reason' => $reason, 'expires_at' => $expiresAt?->toDateString()])
            ->log('fijó la reputación en '.$level->title());

        $this->refresh($user);
    }

    public function unpin(User $user, User $actor): void
    {
        $user->reputationPin()->delete();

        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->withProperties(['type' => 'info'])
            ->log('quitó el nivel fijo de reputación');

        $this->refresh($user);
    }

    /**
     * Recalculates and caches the level. Going up rings the bell; going down a
     * rung is silent (it is usually just time passing); a restriction rings
     * the bell, sends an email and alerts the team; lifting it rings the bell.
     */
    public function refresh(User $user, bool $notify = true): ReputationStanding
    {
        $user->reputationPin()->whereNotNull('expires_at')->where('expires_at', '<=', now())->delete();

        $standing = $this->scorer->standing($user);
        $previous = $user->reputation_level ?? ReputationLevel::Neutral;

        if ($standing->score !== $user->reputation_score) {
            $user->forceFill(['reputation_score' => $standing->score])->save();
        }

        if ($standing->level === $previous && $user->reputation_level_at !== null) {
            return $standing;
        }

        $user->forceFill(['reputation_level' => $standing->level, 'reputation_level_at' => now()])->save();

        if ($standing->level === $previous) {
            return $standing;
        }

        activity()
            ->performedOn($user)
            ->withProperties(['type' => 'info', 'from' => $previous->value, 'to' => $standing->level->value, 'score' => $standing->score])
            ->log("su reputación pasó de {$previous->title()} a {$standing->level->title()}");

        if ($notify && ! $user->isBanned()) {
            $this->announce($user, $previous, $standing->level);
        }

        return $standing;
    }

    /**
     * @return array<int, ReputationSignal>
     */
    private function automaticSignals(): array
    {
        return array_values(array_filter(ReputationSignal::cases(), fn (ReputationSignal $signal): bool => ! $signal->isManual()));
    }

    /**
     * @param  array<int, array{user_id: int, signal: ReputationSignal, source_type: string, source_id: int, occurred_at: Carbon}>  $drafts
     * @param  Collection<string, ReputationEvent>  $existing
     */
    private function syncUser(int $userId, array $drafts, Collection $existing): void
    {
        $seen = [];

        foreach ($drafts as $draft) {
            $key = $draft['signal']->value.'|'.$draft['source_type'].'|'.$draft['source_id'];
            $seen[$key] = true;
            $event = $existing->get($key);

            if ($event === null) {
                ReputationEvent::query()->create([
                    'user_id' => $userId,
                    'signal' => $draft['signal'],
                    'source_type' => $draft['source_type'],
                    'source_id' => $draft['source_id'],
                    'occurred_at' => $draft['occurred_at'],
                ]);

                continue;
            }

            if ($event->isVoided() && $event->voided_by === null && $event->void_reason === self::SOURCE_GONE) {
                $event->update(['voided_at' => null, 'void_reason' => null]);
            }
        }

        foreach ($existing as $key => $event) {
            if (! isset($seen[$key]) && ! $event->isVoided()) {
                $event->update(['voided_at' => now(), 'void_reason' => self::SOURCE_GONE]);
            }
        }
    }

    private function announce(User $user, ReputationLevel $from, ReputationLevel $to): void
    {
        $url = route('reputation.show');

        if ($to === ReputationLevel::Restricted) {
            $this->notifier->send($user, NotificationType::Reputation, 'Tu cuenta tiene restricciones', 'Entrá para ver por qué y cómo pedir una revisión.', $url);
            OutboundMail::send(new ReputationRestrictedNotice($user), $user->email);
            $this->alertTeam($user);

            return;
        }

        if ($from === ReputationLevel::Restricted) {
            $this->notifier->send($user, NotificationType::Reputation, 'Se levantaron las restricciones de tu cuenta', 'Ya podés volver a usar todo con normalidad.', $url);

            return;
        }

        if ($to->isAbove($from) && $to->isPublic()) {
            $this->notifier->send($user, NotificationType::Reputation, "¡Ganaste la huella «{$to->title()}»!", $to->explanation(), $url);
        }
    }

    private function alertTeam(User $user): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new ReputationRestrictedTelegram($user));
        } catch (Throwable $e) {
            logger()->error('Could not deliver Telegram message for a restricted account: '.$e->getMessage());
        }
    }
}
