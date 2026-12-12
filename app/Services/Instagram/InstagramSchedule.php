<?php

namespace App\Services\Instagram;

use App\Enums\InstagramPostStatus;
use App\Enums\InstagramScheduleOrigin;
use App\Jobs\PublishInstagramPostJob;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\InstagramScheduleTelegram;
use App\Settings\InstagramScheduleSettings;
use App\Utils\Enums\PostStatus;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

/**
 * The Instagram posting queue: staff drop prepared cases in, each takes the
 * next free posting time (or a time staff pin), and a tick every few minutes
 * sends at most one that is due.
 *
 * Caption and photos are frozen when the case is queued; when its time comes
 * only what makes it unpublishable is checked again (closed, opted out,
 * imported, no photo, holder banned) and the case is skipped with the reason.
 * Gatherings are picked at that moment, because their caps are per day.
 * Cases the queue picked by itself ({@see InstagramAutoQueue}) must still be
 * ready ({@see InstagramReadiness}) then, and due found cases go first.
 * A Meta failure is never retried by itself: staff hear about it and three
 * in a row pause the queue (the token is likely dead).
 */
class InstagramSchedule
{
    /**
     * Past this, a due case waits for staff instead of going out late.
     */
    public const HOLD_AFTER_HOURS = 6;

    /**
     * Scheduled attempts failing in a row that pause the queue.
     */
    public const PAUSE_AFTER_FAILURES = 3;

    /**
     * A new case never takes a slot closer than this.
     */
    private const LEAD_MINUTES = 5;

    /**
     * A post still marked as on its way after this is considered stuck and
     * stops holding the queue.
     */
    private const STUCK_PENDING_MINUTES = 60;

    private const SEARCH_DAYS = 365;

    public function __construct(
        private InstagramScheduleSettings $settings,
        private InstagramPetPublishing $publishing,
        private InstagramPublisher $publisher,
        private InstagramCaption $caption,
        private InstagramCollaborators $collaborators,
        private InstagramReadiness $readiness,
    ) {}

    public function settings(): InstagramScheduleSettings
    {
        return $this->settings;
    }

    /**
     * The posting times, valid and in order.
     *
     * @return list<string>
     */
    public function slots(): array
    {
        $slots = array_values(array_unique(array_filter(
            array_map(fn ($slot): string => trim((string) $slot), $this->settings->slots),
            fn (string $slot): bool => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $slot),
        )));
        sort($slots);

        return $slots;
    }

    /**
     * The earliest posting time nobody holds, on a day under the cap.
     */
    public function nextFreeSlot(): Carbon
    {
        $slots = $this->slots();

        if ($slots === []) {
            throw new RuntimeException('No hay horarios de publicación configurados.');
        }

        $from = now()->addMinutes(self::LEAD_MINUTES);
        $cap = max(1, $this->settings->dailyCap);

        for ($offset = 0; $offset <= self::SEARCH_DAYS; $offset++) {
            $day = $from->copy()->startOfDay()->addDays($offset);
            $taken = $this->timesTakenOn($day);

            if ($this->regularCountOn($day) >= $cap) {
                continue;
            }

            foreach ($slots as $slot) {
                $time = $day->copy()->setTimeFromTimeString($slot);

                if ($time->greaterThanOrEqualTo($from) && ! in_array($time->format('Y-m-d H:i'), $taken, true)) {
                    return $time;
                }
            }
        }

        throw new RuntimeException('No quedan horarios libres en el próximo año.');
    }

    /**
     * Queue one case as it is: default caption, every public photo,
     * gatherings picked when it goes out.
     */
    public function add(LostPet|FoundPet|SeenPet $post, ?User $user, bool $force = false): InstagramPost
    {
        return $this->publishing->schedule($post, $this->caption->build($post), $user, $this->nextFreeSlot(), force: $force);
    }

    /**
     * Read a list of references as staff paste them: one per line or
     * separated by commas, repeated ones once.
     *
     * @param  string|array<int, mixed>|null  $input
     * @return list<string>
     */
    public function parseReferences(string|array|null $input): array
    {
        $parts = is_array($input) ? $input : preg_split('/[\r\n,;]+/', (string) $input);

        $references = array_map(fn ($part): string => trim((string) $part), $parts ?: []);

        return array_values(array_unique(array_filter($references, fn (string $reference): bool => $reference !== '')));
    }

    /**
     * Each reference judged before queueing: what stops it, what needs
     * a force, or whether it is already waiting in the queue.
     *
     * @param  list<string>  $references
     * @return list<array{reference: string, post: LostPet|FoundPet|SeenPet|null, state: string, notes: list<string>}>
     */
    public function review(array $references): array
    {
        return array_map(function (string $reference): array {
            $post = $this->publishing->find($reference);

            if ($post === null) {
                return ['reference' => $reference, 'post' => null, 'state' => 'missing', 'notes' => ['No encontramos un aviso con esa referencia.']];
            }

            $last = $this->publishing->lastOut($post->petable);

            if ($last?->status === InstagramPostStatus::Scheduled) {
                return ['reference' => $post->petable->reference(), 'post' => $post, 'state' => 'scheduled', 'notes' => ['Ya está programado para el '.$last->scheduled_for?->format('d/m H:i').'.']];
            }

            $blockers = $this->publishing->blockers($post);

            if ($blockers !== []) {
                return ['reference' => $post->petable->reference(), 'post' => $post, 'state' => 'blocked', 'notes' => $blockers];
            }

            $warnings = $this->publishing->warnings($post);

            return ['reference' => $post->petable->reference(), 'post' => $post, 'state' => $warnings === [] ? 'ok' : 'warning', 'notes' => $warnings];
        }, $references);
    }

    /**
     * Queue several cases in the order given. A case needing a force goes
     * only when its reference is in $forced.
     *
     * @param  list<string>  $references
     * @param  list<string>  $forced
     * @return array{scheduled: list<InstagramPost>, errors: array<string, string>}
     */
    public function addMany(array $references, ?User $user, array $forced = []): array
    {
        $forced = array_map(fn (string $reference): string => mb_strtoupper(preg_replace('/\s+/', '', $reference) ?? ''), $forced);
        $scheduled = [];
        $errors = [];

        foreach ($references as $reference) {
            $post = $this->publishing->find($reference);

            if ($post === null) {
                $errors[$reference] = 'No encontramos un aviso con esa referencia.';

                continue;
            }

            $key = mb_strtoupper(preg_replace('/\s+/', '', $post->petable->reference()) ?? '');

            try {
                $scheduled[] = $this->add($post, $user, in_array($key, $forced, true));
            } catch (RuntimeException $exception) {
                $errors[$post->petable->reference()] = $exception->getMessage();
            }
        }

        return ['scheduled' => $scheduled, 'errors' => $errors];
    }

    /**
     * Swap a case with the one before (-1) or after (+1) it; pinned cases
     * keep their time and are stepped over.
     */
    public function move(InstagramPost $record, int $step): void
    {
        $this->assertScheduled($record);

        if ($record->schedule_pinned) {
            throw new RuntimeException('Tiene la hora fijada: cambiala o soltala para moverlo.');
        }

        DB::transaction(function () use ($record, $step): void {
            $queue = InstagramPost::query()->scheduled()->where('schedule_pinned', false)->lockForUpdate()->get()->values();
            $index = $queue->search(fn (InstagramPost $row): bool => $row->id === $record->id);
            $other = $index === false ? null : $queue->get($index + ($step < 0 ? -1 : 1));

            if (! $other instanceof InstagramPost) {
                return;
            }

            $mine = $record->scheduled_for;
            $record->update(['scheduled_for' => $other->scheduled_for]);
            $other->update(['scheduled_for' => $mine]);
        });
    }

    /**
     * Fix a case to an exact time that repacking never moves.
     */
    public function pin(InstagramPost $record, Carbon $at): void
    {
        $this->assertScheduled($record);

        if ($at->isPast()) {
            throw new RuntimeException('Elegí un horario que todavía no pasó.');
        }

        $record->update(['scheduled_for' => $at, 'schedule_pinned' => true]);
    }

    /**
     * Let a pinned case follow the queue again, from the next free time.
     */
    public function unpin(InstagramPost $record): void
    {
        $this->assertScheduled($record);

        DB::transaction(function () use ($record): void {
            $record->update(['scheduled_for' => null, 'schedule_pinned' => false]);
            $record->update(['scheduled_for' => $this->nextFreeSlot()]);
        });
    }

    /**
     * Take a case out of the queue: the plan was never an attempt, so the
     * row goes away and the case can be suggested again. A case the queue
     * picked by itself is kept as dismissed instead, or it would queue
     * itself again on the next run.
     */
    public function remove(InstagramPost $record): void
    {
        $this->assertScheduled($record);

        if ($record->schedule_origin !== null) {
            $record->update(['status' => InstagramPostStatus::Dismissed, 'error' => 'El equipo lo sacó de la cola.']);

            return;
        }

        $record->delete();
    }

    /**
     * Send a scheduled case at once, ignoring its time and the gap.
     */
    public function fireNow(InstagramPost $record): InstagramPost
    {
        $this->assertScheduled($record);

        return $this->fire($record) ?? throw new RuntimeException('Ya no estaba programado: actualizá la página.');
    }

    /**
     * Put a failed or skipped case back in the queue, at the next free time.
     */
    public function retry(InstagramPost $record): InstagramPost
    {
        if (! in_array($record->status, [InstagramPostStatus::Failed, InstagramPostStatus::Skipped], true)) {
            throw new RuntimeException('Solo se puede reprogramar una publicación que falló o se salteó.');
        }

        $post = $record->pet->getPostModel();

        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            throw new RuntimeException('El caso ya no tiene un aviso.');
        }

        $blockers = $this->publishing->blockers($post);
        $warnings = $this->publishing->warnings($post);

        if ($blockers !== [] || (! $record->forced && $warnings !== [])) {
            throw new RuntimeException(implode(' ', array_merge($blockers, $record->forced ? [] : $warnings)));
        }

        $this->collaborators->cancel($record);

        $record->update([
            'status' => InstagramPostStatus::Scheduled,
            'scheduled_for' => $this->nextFreeSlot(),
            'schedule_pinned' => false,
            'error' => null,
        ]);

        return $record;
    }

    /**
     * Pack the cases that follow the queue into the current posting times,
     * keeping their order; pinned ones stay where they are.
     */
    public function repack(): int
    {
        return DB::transaction(function (): int {
            $queue = InstagramPost::query()->scheduled()->where('schedule_pinned', false)->lockForUpdate()->get();

            InstagramPost::query()->whereKey($queue->modelKeys())->update(['scheduled_for' => null]);

            foreach ($queue as $record) {
                $record->update(['scheduled_for' => $this->nextFreeSlot()]);
            }

            return $queue->count();
        });
    }

    /**
     * Scheduled cases, soonest first, grouped by day ("Y-m-d").
     *
     * @return Collection<array-key, EloquentCollection<int, InstagramPost>>
     */
    public function days(): Collection
    {
        return InstagramPost::query()->scheduled()->with('pet')->get()
            ->groupBy(fn (InstagramPost $record): string => (string) $record->scheduled_for?->format('Y-m-d'))
            ->toBase();
    }

    /**
     * Due cases left waiting too long: they stay in the queue until staff
     * repack it or send them by hand.
     *
     * @return Collection<int, InstagramPost>
     */
    public function held(): Collection
    {
        return InstagramPost::query()->scheduled()->where('scheduled_for', '<', now()->subHours(self::HOLD_AFTER_HOURS))->with('pet')->get();
    }

    public function isRunning(): bool
    {
        return $this->settings->enabled && ! $this->settings->paused;
    }

    public function pause(?string $reason): void
    {
        $this->settings->paused = true;
        $this->settings->pauseReason = $reason;
        $this->settings->save();
    }

    public function resume(): void
    {
        $this->settings->paused = false;
        $this->settings->pauseReason = null;
        $this->settings->save();
    }

    /**
     * One tick of the scheduler: send at most one due case. Returns what it
     * sent (or skipped), null when nothing was due or the queue waits.
     */
    public function tick(): ?InstagramPost
    {
        if (! $this->isRunning()) {
            return null;
        }

        if (! $this->publisher->isConfigured()) {
            $this->pause('La cuenta de Instagram no está configurada.');
            $this->alert('⏸️ *Cola de Instagram pausada*', 'La cuenta de Instagram no está configurada.');

            return null;
        }

        $this->warnAboutHeld();

        if ($this->waitingForGap()) {
            return null;
        }

        $due = InstagramPost::query()
            ->where('status', InstagramPostStatus::Scheduled)
            ->where('scheduled_for', '<=', now())
            ->where('scheduled_for', '>=', now()->subHours(self::HOLD_AFTER_HOURS))
            ->orderByRaw('case when schedule_origin = ? then 0 else 1 end', [InstagramScheduleOrigin::AutoFound->value])
            ->orderBy('scheduled_for')
            ->orderBy('id')
            ->first();

        return $due === null ? null : $this->fire($due);
    }

    /**
     * After a scheduled attempt ran: tell staff about a failure, and pause
     * the queue when the last ones all failed.
     */
    public function settled(InstagramPost $record): void
    {
        if ($record->scheduled_for === null || $record->status !== InstagramPostStatus::Failed) {
            return;
        }

        $this->alert('⚠️ *No se pudo publicar en Instagram*', $record->pet->reference().': '.mb_substr((string) $record->error, 0, 300));

        $recent = InstagramPost::query()
            ->whereNotNull('scheduled_for')
            ->whereIn('status', [InstagramPostStatus::Published, InstagramPostStatus::Failed])
            ->latest('updated_at')
            ->latest('id')
            ->limit(self::PAUSE_AFTER_FAILURES)
            ->pluck('status');

        if ($recent->count() === self::PAUSE_AFTER_FAILURES && $recent->every(fn (InstagramPostStatus $status): bool => $status === InstagramPostStatus::Failed)) {
            $this->pause('Fallaron '.self::PAUSE_AFTER_FAILURES.' publicaciones seguidas.');
            $this->alert('⏸️ *Cola de Instagram pausada*', 'Fallaron '.self::PAUSE_AFTER_FAILURES.' publicaciones seguidas. Revisá el token antes de reanudarla.');
        }
    }

    /**
     * Claim the row, check it can still go out and hand it to the queue.
     */
    private function fire(InstagramPost $record): ?InstagramPost
    {
        $claimed = InstagramPost::query()
            ->whereKey($record->id)
            ->where('status', InstagramPostStatus::Scheduled)
            ->update(['status' => InstagramPostStatus::Pending, 'updated_at' => now()]);

        if ($claimed !== 1) {
            return null;
        }

        $record->refresh();
        $post = $record->pet?->getPostModel();
        $reason = $this->skipReason($post, $record);

        if ($reason !== null) {
            $record->update(['status' => InstagramPostStatus::Skipped, 'error' => $reason]);

            return $record;
        }

        /** @var LostPet|FoundPet|SeenPet $post */
        $this->dropWithdrawnMention($record, $post);

        try {
            $this->collaborators->plan($record, $post, $this->gatheringsFor($record, $post));
        } catch (Throwable $exception) {
            Log::warning('Could not plan gatherings for a scheduled Instagram post.', ['instagram_post_id' => $record->id, 'error' => $exception->getMessage()]);
        }

        PublishInstagramPostJob::dispatch($record);

        return $record;
    }

    /**
     * What makes the case unpublishable now, or null.
     */
    private function skipReason(mixed $post, InstagramPost $record): ?string
    {
        if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
            return 'El caso ya no tiene un aviso.';
        }

        if ($post->status !== PostStatus::ACTIVE->value) {
            return 'El aviso ya no está activo.';
        }

        $holder = $post->user;

        if ($holder instanceof User && $holder->isBanned()) {
            return 'La cuenta que publicó está suspendida.';
        }

        $blockers = array_filter(
            $this->publishing->blockers($post),
            fn (string $blocker): bool => ! str_contains($blocker, 'no está configurada'),
        );

        if ($blockers === [] && $record->schedule_origin !== null) {
            $blockers = $this->readinessProblems($post);
        }

        return $blockers === [] ? null : implode(' ', $blockers);
    }

    /**
     * Why a case the queue picked by itself is no longer ready, leaving out
     * its own row (now on its way, so it reads as "already out").
     *
     * @return list<string>
     */
    private function readinessProblems(LostPet|FoundPet|SeenPet $post): array
    {
        return array_values(array_filter(
            $this->readiness->evaluate($post)->problems,
            fn (string $problem): bool => $problem !== InstagramReadiness::ALREADY_SETTLED,
        ));
    }

    /**
     * The family took back the mention after the case was queued: their
     * handle leaves the caption, the photo tag and the collaborator.
     */
    private function dropWithdrawnMention(InstagramPost $record, LostPet|FoundPet|SeenPet $post): void
    {
        $handle = InstagramHandle::normalize($post->contact->instagram);

        if ($handle === null || $post->allowsInstagramMention()) {
            return;
        }

        $blocks = array_filter(
            preg_split('/\n{2,}/', $record->caption) ?: [],
            fn (string $block): bool => mb_stripos($block, '@'.$handle) === false,
        );

        $record->update([
            'caption' => implode("\n\n", $blocks),
            'photo_tag' => $record->photo_tag === $handle ? null : $record->photo_tag,
            'collaborator' => $record->collaborator === $handle ? null : $record->collaborator,
        ]);
    }

    /**
     * Staff's choice, minus gatherings that stopped collaborating or hit
     * their caps; the ranking's suggestion when staff left it open.
     *
     * @return list<int>
     */
    private function gatheringsFor(InstagramPost $record, LostPet|FoundPet|SeenPet $post): array
    {
        if ($record->gathering_ids === null) {
            return array_map(fn (InstagramCollaboratorCandidate $candidate): int => $candidate->gathering->id, $this->collaborators->suggest($post));
        }

        $open = collect($this->collaborators->options($post))
            ->reject(fn (InstagramCollaboratorCandidate $candidate): bool => $candidate->capped)
            ->map(fn (InstagramCollaboratorCandidate $candidate): int => $candidate->gathering->id)
            ->all();

        return array_values(array_intersect(array_map('intval', $record->gathering_ids), $open));
    }

    /**
     * Another post went out (or is on its way) too recently.
     */
    private function waitingForGap(): bool
    {
        $gapStart = now()->subMinutes(max(0, $this->settings->minGapMinutes));

        $recentlyPublished = InstagramPost::query()
            ->where('status', InstagramPostStatus::Published)
            ->where('published_at', '>', $gapStart)
            ->exists();

        $onItsWay = InstagramPost::query()
            ->where('status', InstagramPostStatus::Pending)
            ->where('updated_at', '>', now()->subMinutes(self::STUCK_PENDING_MINUTES))
            ->exists();

        return $recentlyPublished || $onItsWay;
    }

    private function warnAboutHeld(): void
    {
        $held = $this->held();

        if ($held->isEmpty() || ! Cache::add('instagram:schedule:held-alert', true, now()->addHours(self::HOLD_AFTER_HOURS))) {
            return;
        }

        $this->alert('⏰ *Cola de Instagram atrasada*', $held->count().' casos pasaron su horario hace más de '.self::HOLD_AFTER_HOURS.' horas y esperan. Usá «Reacomodar» o publicalos a mano.');
    }

    private function alert(string $title, string $body): void
    {
        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new InstagramScheduleTelegram($title, $body, route('admin.instagram.index').'#programadas'));
        } catch (Throwable $exception) {
            Log::error('Failed to send an Instagram queue alert.', ['error' => $exception->getMessage()]);
        }
    }

    /**
     * Found cases the queue picked by itself for that day, sent or waiting.
     */
    public function foundCountOn(Carbon $day): int
    {
        return InstagramPost::query()
            ->whereIn('status', [InstagramPostStatus::Scheduled, InstagramPostStatus::Pending, InstagramPostStatus::Published])
            ->where('schedule_origin', InstagramScheduleOrigin::AutoFound)
            ->whereBetween('scheduled_for', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->count();
    }

    /**
     * Cases holding that day's regular posting cap: everything except found
     * cases still at their own time, which have a cap of their own.
     */
    private function regularCountOn(Carbon $day): int
    {
        return InstagramPost::query()
            ->whereIn('status', [InstagramPostStatus::Scheduled, InstagramPostStatus::Pending, InstagramPostStatus::Published])
            ->whereBetween('scheduled_for', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->where(fn ($query) => $query
                ->whereNull('schedule_origin')
                ->orWhere('schedule_origin', '!=', InstagramScheduleOrigin::AutoFound)
                ->orWhere('schedule_pinned', false))
            ->count();
    }

    /**
     * @return list<string> taken times on that day, "Y-m-d H:i"
     */
    private function timesTakenOn(Carbon $day): array
    {
        return InstagramPost::query()
            ->whereIn('status', [InstagramPostStatus::Scheduled, InstagramPostStatus::Pending, InstagramPostStatus::Published])
            ->whereBetween('scheduled_for', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->pluck('scheduled_for')
            ->map(fn ($time): string => Carbon::parse($time)->format('Y-m-d H:i'))
            ->all();
    }

    private function assertScheduled(InstagramPost $record): void
    {
        if ($record->status !== InstagramPostStatus::Scheduled) {
            throw new RuntimeException('Esta publicación ya no está programada.');
        }
    }
}
