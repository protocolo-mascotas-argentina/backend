<?php

namespace App\Services\Instagram;

use App\Enums\InstagramCollaboratorReason;
use App\Enums\InstagramCollaboratorStatus;
use App\Enums\NotificationType;
use App\Models\FoundPet;
use App\Models\Gathering;
use App\Models\InstagramPost;
use App\Models\InstagramPostCollaborator;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\LocalNetwork\Distance;
use App\Services\Notifications\UserNotifier;
use App\Settings\InstagramCollaboratorSettings;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Every rule for inviting friendly gatherings to share a case we post on
 * Instagram: who qualifies (verified, active, opted in, not paused; the case
 * assigned to them or inside their radius), the order (assigned, closest,
 * accept rate, longest without an invitation), the caps, what goes out with
 * the post, and how their answers are read back and pause a gathering that
 * never accepts or whose account Meta refuses.
 *
 * The family's own account keeps its slot: gatherings only fill the two
 * Instagram leaves next to it.
 */
class InstagramCollaborators
{
    public const MAX_GATHERINGS = 2;

    /**
     * Accept rate given to a gathering never asked before, so new ones are not buried.
     */
    public const NEW_ACCEPT_RATE = 0.5;

    public const FIRST_CHECK_HOURS = 6;

    public const FINAL_CHECK_HOURS = 48;

    /**
     * After this, a post whose answers cannot be read is closed as unanswered.
     */
    private const GIVE_UP_HOURS = 72;

    public const PAUSE_UNACCEPTED = 'no_acepta';

    public const PAUSE_INVALID_ACCOUNT = 'cuenta_invalida';

    public function __construct(
        private InstagramCollaboratorSettings $settings,
        private InstagramPublisher $publisher,
        private UserNotifier $notifier,
    ) {}

    /**
     * The gatherings to fill in on the preview: best first, within the caps.
     *
     * @return list<InstagramCollaboratorCandidate>
     */
    public function suggest(LostPet|FoundPet|SeenPet $post): array
    {
        return array_slice(
            array_values(array_filter($this->candidates($post), fn (InstagramCollaboratorCandidate $candidate): bool => ! $candidate->capped)),
            0,
            self::MAX_GATHERINGS,
        );
    }

    /**
     * Every invitable gathering for the case, ranked: assigned and nearby
     * ones first (capped ones flagged), then the rest, which staff may still
     * add by hand.
     *
     * @return list<InstagramCollaboratorCandidate>
     */
    public function options(LostPet|FoundPet|SeenPet $post): array
    {
        $ranked = $this->candidates($post);
        $taken = array_map(fn (InstagramCollaboratorCandidate $candidate): int => $candidate->gathering->id, $ranked);

        $others = $this->invitable($post)
            ->reject(fn (Gathering $gathering): bool => in_array($gathering->id, $taken, true))
            ->sortBy('name')
            ->map(fn (Gathering $gathering): InstagramCollaboratorCandidate => new InstagramCollaboratorCandidate(
                $gathering,
                InstagramCollaboratorReason::Staff,
                $this->distanceTo($post, $gathering),
                $this->acceptRate($gathering),
                $this->isCapped($gathering, false),
            ))
            ->values()
            ->all();

        return array_merge($ranked, $others);
    }

    /**
     * Gatherings the case is assigned to or inside the radius of, ranked.
     *
     * @return list<InstagramCollaboratorCandidate>
     */
    public function candidates(LostPet|FoundPet|SeenPet $post): array
    {
        $assigned = $post instanceof LostPet || $post instanceof FoundPet
            ? $post->activeGatherings()->pluck('gatherings.id')->map(fn ($id): int => (int) $id)->all()
            : [];

        $candidates = [];

        foreach ($this->invitable($post) as $gathering) {
            $distance = $this->distanceTo($post, $gathering);
            $isAssigned = in_array($gathering->id, $assigned, true);

            if (! $isAssigned && ($distance === null || ! $gathering->hasInstagramArea() || $distance > $gathering->instagram_radius_km)) {
                continue;
            }

            $candidates[] = [
                'candidate' => new InstagramCollaboratorCandidate(
                    $gathering,
                    $isAssigned ? InstagramCollaboratorReason::Assigned : InstagramCollaboratorReason::Nearby,
                    $distance,
                    $this->acceptRate($gathering),
                    $this->isCapped($gathering, $isAssigned),
                ),
                'last' => $this->lastInvitedAt($gathering),
            ];
        }

        usort($candidates, function (array $a, array $b): int {
            /** @var InstagramCollaboratorCandidate $first */
            $first = $a['candidate'];
            /** @var InstagramCollaboratorCandidate $second */
            $second = $b['candidate'];

            return [
                $first->reason === InstagramCollaboratorReason::Assigned ? 0 : 1,
                (int) round($first->distanceKm ?? 0),
                -$first->acceptRate,
                $a['last'] ?? 0,
            ] <=> [
                $second->reason === InstagramCollaboratorReason::Assigned ? 0 : 1,
                (int) round($second->distanceKm ?? 0),
                -$second->acceptRate,
                $b['last'] ?? 0,
            ];
        });

        return array_map(fn (array $row): InstagramCollaboratorCandidate => $row['candidate'], $candidates);
    }

    /**
     * Write down the gatherings chosen on the preview, before the post goes out.
     *
     * @param  list<int>  $gatheringIds
     */
    public function plan(InstagramPost $record, LostPet|FoundPet|SeenPet $post, array $gatheringIds): void
    {
        $gatheringIds = array_values(array_unique($gatheringIds));

        if ($gatheringIds === []) {
            return;
        }

        if (count($gatheringIds) > self::MAX_GATHERINGS) {
            throw new RuntimeException('Se pueden invitar hasta '.self::MAX_GATHERINGS.' agrupaciones por publicación.');
        }

        $options = collect($this->options($post))->keyBy(fn (InstagramCollaboratorCandidate $candidate): int => $candidate->gathering->id);

        foreach ($gatheringIds as $id) {
            $candidate = $options->get($id);

            if (! $candidate instanceof InstagramCollaboratorCandidate) {
                throw new RuntimeException('Una de las agrupaciones elegidas ya no colabora con nuestro Instagram.');
            }

            if (in_array(mb_strtolower((string) $candidate->gathering->instagram_handle), [mb_strtolower((string) $record->collaborator)], true)) {
                continue;
            }

            InstagramPostCollaborator::create([
                'instagram_post_id' => $record->id,
                'gathering_id' => $id,
                'username' => (string) $candidate->gathering->instagram_handle,
                'reason' => $candidate->reason,
                'distance_km' => $candidate->distanceKm === null ? null : round($candidate->distanceKm, 1),
                'status' => InstagramCollaboratorStatus::Planned,
            ]);
        }
    }

    /**
     * The accounts to send with the post. A gathering that stopped
     * collaborating since the preview is left out.
     *
     * @return list<string>
     */
    public function handlesFor(InstagramPost $record): array
    {
        $handles = [];

        foreach ($this->planned($record) as $row) {
            $gathering = Gathering::query()->invitableOnInstagram()->find($row->gathering_id);

            if (! $gathering instanceof Gathering) {
                $row->update(['status' => InstagramCollaboratorStatus::Cancelled, 'error' => 'Dejó de colaborar antes de que saliera el post.']);

                continue;
            }

            $row->update(['username' => (string) $gathering->instagram_handle]);
            $handles[] = (string) $gathering->instagram_handle;
        }

        return $handles;
    }

    /**
     * The post went out: the gatherings are invited, or Meta refused them
     * and the post went without them.
     */
    public function sent(InstagramPost $record, ?string $droppedError): void
    {
        foreach ($this->planned($record) as $row) {
            if ($droppedError !== null) {
                $row->update([
                    'status' => InstagramCollaboratorStatus::Rejected,
                    'final_at' => now(),
                    'error' => mb_substr($droppedError, 0, 1000),
                ]);
                $this->pauseIfInvalid($row->gathering);

                continue;
            }

            $row->update(['status' => InstagramCollaboratorStatus::Pending, 'invited_at' => now()]);
            $this->tellInvited($row, $record);
        }
    }

    /**
     * The post never went out.
     */
    public function cancel(InstagramPost $record): void
    {
        foreach ($this->planned($record) as $row) {
            $row->update(['status' => InstagramCollaboratorStatus::Cancelled]);
        }
    }

    /**
     * Read back the answers of invitations old enough for a look, and pause
     * gatherings that keep leaving them unanswered. Returns how many rows changed.
     */
    public function checkDue(): int
    {
        $rows = InstagramPostCollaborator::query()
            ->with(['instagramPost', 'gathering'])
            ->where('status', InstagramCollaboratorStatus::Pending)
            ->whereNull('final_at')
            ->where('invited_at', '<=', now()->subHours(self::FIRST_CHECK_HOURS))
            ->where(fn ($query) => $query
                ->whereNull('checked_at')
                ->orWhere('invited_at', '<=', now()->subHours(self::FINAL_CHECK_HOURS)))
            ->get();

        $checked = 0;

        foreach ($rows->groupBy('instagram_post_id') as $group) {
            $checked += $this->check($group);
        }

        return $checked;
    }

    public function acceptRate(Gathering $gathering): float
    {
        $final = InstagramPostCollaborator::query()
            ->where('gathering_id', $gathering->id)
            ->whereNotNull('final_at')
            ->whereIn('status', [InstagramCollaboratorStatus::Accepted, InstagramCollaboratorStatus::Declined, InstagramCollaboratorStatus::Pending]);

        $total = (clone $final)->count();
        $accepted = $total === 0 ? 0 : $final->where('status', InstagramCollaboratorStatus::Accepted)->count();

        return $total === 0 ? self::NEW_ACCEPT_RATE : $accepted / $total;
    }

    /**
     * A gathering's admins switched the invitations back on after a pause.
     */
    public function resume(Gathering $gathering): void
    {
        $gathering->update(['instagram_paused_at' => null, 'instagram_pause_reason' => null]);
    }

    /**
     * @param  Collection<int, InstagramPostCollaborator>  $rows  one post's due rows
     */
    private function check(Collection $rows): int
    {
        /** @var InstagramPostCollaborator $first */
        $first = $rows->first();
        $record = $first->instagramPost;
        $isFinal = fn (InstagramPostCollaborator $row): bool => $row->invited_at !== null && $row->invited_at->lte(now()->subHours(self::FINAL_CHECK_HOURS));

        if ($record->media_id === null || (str_starts_with($record->media_id, 'dry-run-') && ! $this->publisher->isDryRun())) {
            $answers = [];
        } else {
            try {
                $answers = $this->publisher->collaborators($record->media_id);
            } catch (RuntimeException $exception) {
                logger()->warning("Instagram collaborators could not be read: {$exception->getMessage()}", ['instagram_post_id' => $record->id]);

                foreach ($rows as $row) {
                    $giveUp = $row->invited_at !== null && $row->invited_at->lte(now()->subHours(self::GIVE_UP_HOURS));
                    $row->update(['checked_at' => now(), 'final_at' => $giveUp ? now() : null]);

                    if ($giveUp) {
                        $this->pauseIfUnaccepted($row->gathering);
                    }
                }

                return 0;
            }
        }

        foreach ($rows as $row) {
            $status = match ($answers[mb_strtolower($row->username)] ?? null) {
                'accepted' => InstagramCollaboratorStatus::Accepted,
                'declined', 'rejected' => InstagramCollaboratorStatus::Declined,
                default => InstagramCollaboratorStatus::Pending,
            };

            $final = $status !== InstagramCollaboratorStatus::Pending || $isFinal($row);

            $row->update(['status' => $status, 'checked_at' => now(), 'final_at' => $final ? now() : null]);

            if ($final && $status !== InstagramCollaboratorStatus::Accepted) {
                $this->pauseIfUnaccepted($row->gathering);
            }
        }

        return $rows->count();
    }

    /**
     * @return Collection<int, Gathering>
     */
    private function invitable(LostPet|FoundPet|SeenPet $post): Collection
    {
        $family = mb_strtolower((string) InstagramHandle::normalize($post->contact->instagram));

        return Gathering::query()
            ->invitableOnInstagram()
            ->get()
            ->reject(fn (Gathering $gathering): bool => $family !== '' && mb_strtolower((string) $gathering->instagram_handle) === $family)
            ->values();
    }

    private function distanceTo(LostPet|FoundPet|SeenPet $post, Gathering $gathering): ?float
    {
        $location = $post->location;

        if (! $gathering->hasInstagramArea() || ! $location->hasCoordinates()) {
            return null;
        }

        return Distance::km((float) $location->lat, (float) $location->lng, (float) $gathering->instagram_center_lat, (float) $gathering->instagram_center_lng);
    }

    private function isCapped(Gathering $gathering, bool $assigned): bool
    {
        $counted = InstagramPostCollaborator::query()
            ->where('gathering_id', $gathering->id)
            ->whereIn('status', InstagramCollaboratorStatus::counted());

        if ((clone $counted)->where('created_at', '>=', now()->subDays(7))->count() >= $this->settings->weeklyCap) {
            return true;
        }

        return ! $assigned && (clone $counted)->where('created_at', '>=', now()->subDay())->count() >= $this->settings->dailyCap;
    }

    private function lastInvitedAt(Gathering $gathering): ?int
    {
        $last = InstagramPostCollaborator::query()
            ->where('gathering_id', $gathering->id)
            ->whereIn('status', InstagramCollaboratorStatus::counted())
            ->max('created_at');

        return $last === null ? null : strtotime((string) $last);
    }

    /**
     * @return Collection<int, InstagramPostCollaborator>
     */
    private function planned(InstagramPost $record): Collection
    {
        return InstagramPostCollaborator::query()
            ->with('gathering')
            ->where('instagram_post_id', $record->id)
            ->where('status', InstagramCollaboratorStatus::Planned)
            ->get();
    }

    private function pauseIfUnaccepted(Gathering $gathering): void
    {
        $limit = max(1, $this->settings->pauseAfterUnaccepted);

        $last = InstagramPostCollaborator::query()
            ->where('gathering_id', $gathering->id)
            ->whereNotNull('final_at')
            ->whereIn('status', [InstagramCollaboratorStatus::Accepted, InstagramCollaboratorStatus::Declined, InstagramCollaboratorStatus::Pending])
            ->latest('final_at')
            ->latest('id')
            ->limit($limit)
            ->pluck('status');

        if ($last->count() === $limit && $last->every(fn (InstagramCollaboratorStatus $status): bool => $status !== InstagramCollaboratorStatus::Accepted)) {
            $this->pause($gathering, self::PAUSE_UNACCEPTED);
        }
    }

    private function pauseIfInvalid(Gathering $gathering): void
    {
        $limit = max(1, $this->settings->pauseAfterRejected);

        $last = InstagramPostCollaborator::query()
            ->where('gathering_id', $gathering->id)
            ->whereNotIn('status', [InstagramCollaboratorStatus::Planned, InstagramCollaboratorStatus::Cancelled])
            ->latest('id')
            ->limit($limit)
            ->pluck('status');

        if ($last->count() === $limit && $last->every(fn (InstagramCollaboratorStatus $status): bool => $status === InstagramCollaboratorStatus::Rejected)) {
            $this->pause($gathering, self::PAUSE_INVALID_ACCOUNT);
        }
    }

    private function pause(Gathering $gathering, string $reason): void
    {
        if ($gathering->instagram_paused_at !== null) {
            return;
        }

        $gathering->update(['instagram_paused_at' => now(), 'instagram_pause_reason' => $reason]);

        $body = $reason === self::PAUSE_INVALID_ACCOUNT
            ? 'Instagram no aceptó la cuenta @'.$gathering->instagram_handle.' como colaboradora. Revisá que exista y sea pública, y reactivá las invitaciones.'
            : 'Las últimas invitaciones quedaron sin aceptar. Cuando quieras volver a recibirlas, reactivalas.';

        foreach ($gathering->admins as $admin) {
            if (! $admin instanceof User) {
                continue;
            }

            $this->notifier->send($admin, NotificationType::Gathering, "Pausamos las invitaciones de Instagram a {$gathering->name}", $body, route('gatherings.instagram.edit', $gathering));
        }

        activity()
            ->performedOn($gathering)
            ->withProperties(['reason' => $reason])
            ->log('Pausó las invitaciones de Instagram de la agrupación');
    }

    private function tellInvited(InstagramPostCollaborator $row, InstagramPost $record): void
    {
        $gathering = $row->gathering;
        $name = $record->pet->name ?: 'un caso';

        foreach ($gathering->admins as $admin) {
            if (! $admin instanceof User) {
                continue;
            }

            $this->notifier->send(
                $admin,
                NotificationType::Gathering,
                'Te invitamos a colaborar en Instagram',
                "Aceptá la invitación desde la app de Instagram (@{$row->username}) para que {$name} aparezca también en el perfil de {$gathering->name}.",
                $record->permalink ?? route('gatherings.instagram.edit', $gathering),
            );
        }
    }
}
