<?php

namespace App\Services\Reputation;

use App\Enums\ReputationSignal;
use App\Models\CalcoAccessBlock;
use App\Models\CalcoDifusor;
use App\Models\FoundPet;
use App\Models\LocalNetworkMember;
use App\Models\LocalNetworkMissionCheckin;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetPostMember;
use App\Models\Profile;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\Vote;
use App\Settings\ReputationSettings;
use App\Utils\Enums\LocalNetworkMemberRole;
use App\Utils\Enums\LocalNetworkMemberStatus;
use App\Utils\Enums\MatchCaseCloseReason;
use App\Utils\Votes\VoteItems;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Reads the automatic reputation signals from the rows that prove them, for a
 * batch of accounts at once. The same pass serves the first rebuild and the
 * nightly refresh, so history and live activity can never disagree.
 *
 * @phpstan-type Draft array{user_id: int, signal: ReputationSignal, source_type: string, source_id: int, occurred_at: Carbon}
 */
class ReputationCollector
{
    public function __construct(private ReputationSettings $settings) {}

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array<int, Draft>> drafts grouped by user id
     */
    public function collect(array $userIds): array
    {
        $drafts = array_fill_keys($userIds, []);

        foreach ([
            $this->account($userIds),
            $this->posts($userIds),
            $this->sightings($userIds),
            $this->votes($userIds),
            $this->testimonials($userIds),
            $this->networks($userIds),
            $this->misc($userIds),
            $this->blocks($userIds),
        ] as $batch) {
            foreach ($batch as $draft) {
                $drafts[$draft['user_id']][] = $draft;
            }
        }

        return $drafts;
    }

    /**
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function account(array $userIds): iterable
    {
        $users = User::query()->whereIn('id', $userIds)->get(['id', 'email_verified_at', 'google_id', 'facebook_id', 'created_at']);

        foreach ($users as $user) {
            if ($user->email_verified_at !== null) {
                yield $this->draft($user->id, ReputationSignal::EmailVerified, $user, $user->email_verified_at);
            }

            if ($user->google_id !== null || $user->facebook_id !== null) {
                yield $this->draft($user->id, ReputationSignal::SocialLogin, $user, $user->created_at);
            }

            if ($user->created_at !== null && $user->created_at->lte(now()->subDays(90))) {
                yield $this->draft($user->id, ReputationSignal::AccountAge, $user, $user->created_at->copy()->addDays(90));
            }
        }

        foreach (Profile::query()->whereIn('user_id', $userIds)->where('is_verified', true)->get(['id', 'user_id', 'updated_at']) as $profile) {
            yield $this->draft($profile->user_id, ReputationSignal::LegacyVerified, $profile, $profile->updated_at);
        }
    }

    /**
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function posts(array $userIds): iterable
    {
        $byKind = [
            [LostPet::query(), ReputationSignal::LostReunited],
            [FoundPet::query(), ReputationSignal::FoundReturned],
        ];

        foreach ($byKind as [$query, $reunionSignal]) {
            foreach ($query->whereIn('user_id', $userIds)->get(['id', 'user_id', 'reunited_pet_id', 'reunited_at', 'created_at']) as $post) {
                yield $this->draft($post->user_id, ReputationSignal::PostPublished, $post, $post->created_at);

                if ($post->reunited_pet_id !== null) {
                    yield $this->draft($post->user_id, $reunionSignal, $post, $post->reunited_at ?? $post->created_at);
                }
            }
        }

        $members = PetPostMember::query()->whereIn('user_id', $userIds)->whereNotNull('joined_at')->get(['id', 'user_id', 'joined_at']);

        foreach ($members as $member) {
            yield $this->draft($member->user_id, ReputationSignal::CoManager, $member, $member->joined_at);
        }
    }

    /**
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function sightings(array $userIds): iterable
    {
        foreach (SeenPet::query()->whereIn('user_id', $userIds)->get(['id', 'user_id', 'reunited_pet_id', 'reunited_at', 'created_at']) as $seenPet) {
            yield $this->draft($seenPet->user_id, ReputationSignal::SightingReported, $seenPet, $seenPet->created_at);

            if ($seenPet->reunited_pet_id !== null) {
                yield $this->draft($seenPet->user_id, ReputationSignal::SightingReunited, $seenPet, $seenPet->reunited_at ?? $seenPet->created_at);
            }
        }

        foreach (QuickSightseeing::query()->whereIn('user_id', $userIds)->get(['id', 'user_id', 'linked_at', 'linked_by', 'created_at']) as $quick) {
            yield $this->draft($quick->user_id, ReputationSignal::SightingReported, $quick, $quick->created_at);

            if ($quick->linked_at !== null && $quick->linked_by !== $quick->user_id) {
                yield $this->draft($quick->user_id, ReputationSignal::SightingLinked, $quick, $quick->linked_at);
            }
        }
    }

    /**
     * Votes that agreed with how a match case ended: up on a reunion, down on
     * a discarded pair. Votes from either family don't count.
     *
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function votes(array $userIds): iterable
    {
        $votes = Vote::query()
            ->join('match_cases', 'match_cases.pet_comparison_id', '=', 'votes.votable_id')
            ->leftJoin('lost_pets', 'lost_pets.id', '=', 'match_cases.lost_pet_id')
            ->leftJoin('found_pets', 'found_pets.id', '=', 'match_cases.found_pet_id')
            ->where('votes.votable_type', (new PetComparison)->getMorphClass())
            ->whereIn('votes.user_id', $userIds)
            ->whereNull('match_cases.deleted_at')
            ->where(fn ($query) => $query
                ->where(fn ($up) => $up->where('votes.vote_type', VoteItems::UP)->where('match_cases.close_reason', MatchCaseCloseReason::Reunited->value))
                ->orWhere(fn ($down) => $down->where('votes.vote_type', VoteItems::DOWN)->where('match_cases.close_reason', MatchCaseCloseReason::Discarded->value)))
            ->where(fn ($query) => $query->whereNull('lost_pets.user_id')->orWhereColumn('lost_pets.user_id', '!=', 'votes.user_id'))
            ->where(fn ($query) => $query->whereNull('found_pets.user_id')->orWhereColumn('found_pets.user_id', '!=', 'votes.user_id'))
            ->get(['votes.id', 'votes.user_id', 'match_cases.closed_at']);

        foreach ($votes as $vote) {
            yield $this->draft($vote->user_id, ReputationSignal::VoteAgreed, $vote, Carbon::parse($vote->getAttribute('closed_at') ?? now()));
        }
    }

    /**
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function testimonials(array $userIds): iterable
    {
        $testimonials = Testimonial::query()
            ->join('lost_pets', 'lost_pets.reunited_pet_id', '=', 'testimonials.reunited_pet_id')
            ->where('testimonials.approved', true)
            ->whereIn('lost_pets.user_id', $userIds)
            ->get(['testimonials.id', 'testimonials.created_at', 'lost_pets.user_id']);

        foreach ($testimonials as $testimonial) {
            yield $this->draft((int) $testimonial->getAttribute('user_id'), ReputationSignal::TestimonialApproved, $testimonial, $testimonial->created_at);
        }
    }

    /**
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function networks(array $userIds): iterable
    {
        foreach (LocalNetworkMissionCheckin::query()->whereIn('user_id', $userIds)->get(['id', 'user_id', 'created_at']) as $checkin) {
            yield $this->draft($checkin->user_id, ReputationSignal::MissionCheckin, $checkin, $checkin->created_at);
        }

        $leaders = LocalNetworkMember::query()
            ->whereIn('user_id', $userIds)
            ->where('status', LocalNetworkMemberStatus::Active)
            ->whereIn('role', [LocalNetworkMemberRole::Initiator, LocalNetworkMemberRole::Coordinator, LocalNetworkMemberRole::Moderator])
            ->get(['id', 'user_id', 'joined_at', 'created_at']);

        foreach ($leaders as $leader) {
            yield $this->draft($leader->user_id, ReputationSignal::NetworkRole, $leader, $leader->joined_at ?? $leader->created_at);
        }
    }

    /**
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function misc(array $userIds): iterable
    {
        foreach (CalcoDifusor::query()->whereIn('user_id', $userIds)->get(['id', 'user_id', 'created_at']) as $difusor) {
            yield $this->draft($difusor->user_id, ReputationSignal::CalcoDifusor, $difusor, $difusor->created_at);
        }

        foreach (CalcoAccessBlock::query()->whereIn('user_id', $userIds)->get(['id', 'user_id', 'created_at']) as $block) {
            yield $this->draft($block->user_id, ReputationSignal::CalcoBlocked, $block, $block->created_at);
        }
    }

    /**
     * Several different people blocking the account in a short window. One
     * event per account, which goes away (voided) once the window passes.
     *
     * @param  array<int, int>  $userIds
     * @return iterable<Draft>
     */
    private function blocks(array $userIds): iterable
    {
        $rows = UserBlock::query()
            ->whereIn('blocked_id', $userIds)
            ->where('created_at', '>=', now()->subDays($this->settings->blockedByDays))
            ->groupBy('blocked_id')
            ->havingRaw('count(distinct blocker_id) >= ?', [$this->settings->blockedByThreshold])
            ->selectRaw('blocked_id, max(created_at) as last_blocked_at')
            ->toBase()
            ->get();

        $users = User::query()->whereIn('id', $rows->pluck('blocked_id'))->get()->keyBy('id');

        foreach ($rows as $row) {
            yield $this->draft((int) $row->blocked_id, ReputationSignal::BlockedByMany, $users[$row->blocked_id], Carbon::parse($row->last_blocked_at));
        }
    }

    /**
     * @return Draft
     */
    private function draft(int $userId, ReputationSignal $signal, Model $source, mixed $occurredAt): array
    {
        return [
            'user_id' => $userId,
            'signal' => $signal,
            'source_type' => $source->getMorphClass(),
            'source_id' => (int) $source->getKey(),
            'occurred_at' => $occurredAt === null ? now() : Carbon::parse($occurredAt),
        ];
    }
}
