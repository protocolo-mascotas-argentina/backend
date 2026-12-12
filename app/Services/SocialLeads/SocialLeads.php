<?php

namespace App\Services\SocialLeads;

use App\Enums\NotificationType;
use App\Enums\PetPostAbility;
use App\Enums\SocialLeadCertainty;
use App\Enums\SocialLeadSignal;
use App\Enums\SocialLeadVerdict;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PhotoLookup;
use App\Models\QuickSearch;
use App\Models\SocialLead;
use App\Models\SocialLeadReport;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Vale la pena revisar": someone using the browser extension attaches the
 * social post they were looking at to a lost or found case that came up in
 * their searches. Every rule lives here.
 *
 * - Only an active lost or found case run by a family (not a partner copy),
 *   and only one that appeared in the person's own Buscador or photo search,
 *   which is also where the certainty signals come from.
 * - The same post can go to several cases; one lead per case + post, one
 *   report per person, aggregated (strongest certainty, every signal, best
 *   photo score, how many people).
 * - The family (holder and co-managers) sees it right away and gets one bell
 *   per new lead; staff with `add links` see and hide them. Never public.
 */
class SocialLeads
{
    public const STAFF_PERMISSION = 'add links';

    public function __construct(private UserNotifier $notifier) {}

    public function dailyCap(): int
    {
        return max(1, (int) config('biz.social_leads.daily_cap', 20));
    }

    /**
     * @throws SocialLeadRefused
     */
    public function attach(
        User $reporter,
        Pet $pet,
        ?string $url,
        SocialLeadCertainty $certainty,
        ?QuickSearch $search = null,
        ?PhotoLookup $lookup = null,
    ): SocialLead {
        $post = SocialPostUrl::parse($url) ?? throw SocialLeadRefused::invalidUrl();
        $case = $this->openCase($pet) ?? throw SocialLeadRefused::closedCase();

        [$signals, $score] = $this->signals($reporter, $pet, $search, $lookup);
        if ($signals === []) {
            throw SocialLeadRefused::notInResults();
        }

        if ($this->reportedToday($reporter) >= $this->dailyCap()) {
            throw SocialLeadRefused::dailyCap($this->dailyCap());
        }

        [$lead, $created] = DB::transaction(function () use ($reporter, $pet, $post, $certainty, $signals, $score, $search, $lookup): array {
            $lead = SocialLead::query()
                ->where('pet_id', $pet->getKey())
                ->where('url_hash', $post->hash())
                ->lockForUpdate()
                ->first();
            $created = $lead === null;

            $lead ??= SocialLead::create([
                'pet_id' => $pet->getKey(),
                'url' => $post->url,
                'url_hash' => $post->hash(),
                'platform' => $post->platform,
                'certainty' => $certainty,
                'found_by' => $signals,
                'photo_score' => $score,
                'first_reported_by' => $reporter->getKey(),
            ]);

            SocialLeadReport::updateOrCreate(
                ['social_lead_id' => $lead->getKey(), 'user_id' => $reporter->getKey()],
                [
                    'certainty' => $certainty,
                    'found_by' => $signals,
                    'photo_score' => $score,
                    'quick_search_id' => $search?->getKey(),
                    'photo_lookup_id' => $lookup?->getKey(),
                ],
            );

            $this->aggregate($lead);

            return [$lead, $created];
        });

        activity()
            ->causedBy($reporter)
            ->performedOn($pet)
            ->withProperties(['type' => 'info', 'social_lead_id' => $lead->getKey(), 'certainty' => $certainty->value, 'found_by' => $signals])
            ->log('marcó una publicación en redes para revisar');

        if ($created) {
            $this->bellFamily($case, $lead, $reporter);
        }

        return $lead;
    }

    /**
     * Whether this viewer sees the case's leads: its family and staff.
     */
    public function canView(?User $viewer, LostPet|FoundPet $post): bool
    {
        return $viewer !== null
            && ($viewer->can(self::STAFF_PERMISSION) || $viewer->can(PetPostAbility::Manage, $post));
    }

    public function canHide(?User $viewer): bool
    {
        return $viewer?->can(self::STAFF_PERMISSION) ?? false;
    }

    /**
     * The leads the case page lists: hidden ones only for staff, "no es" at
     * the end, the strongest first.
     *
     * @return Collection<int, SocialLead>
     */
    public function forCase(Pet $pet, ?User $viewer): Collection
    {
        return SocialLead::query()
            ->where('pet_id', $pet->getKey())
            ->when(! $this->canHide($viewer), fn ($query) => $query->visible())
            ->get()
            ->sortByDesc(fn (SocialLead $lead): array => [
                $lead->family_verdict === SocialLeadVerdict::NotIt ? 0 : 1,
                $lead->hidden_at === null ? 1 : 0,
                $lead->certainty->rank(),
                count($lead->signals()),
                $lead->reports_count,
                $lead->photo_score ?? 0,
                $lead->created_at->getTimestamp(),
            ])
            ->values();
    }

    public function answer(SocialLead $lead, User $manager, ?SocialLeadVerdict $verdict): void
    {
        $lead->update([
            'family_verdict' => $verdict,
            'verdict_by' => $verdict === null ? null : $manager->getKey(),
            'verdict_at' => $verdict === null ? null : now(),
        ]);

        activity()
            ->causedBy($manager)
            ->performedOn($lead->pet)
            ->withProperties(['type' => 'info', 'social_lead_id' => $lead->getKey(), 'verdict' => $verdict?->value])
            ->log('respondió una publicación en redes para revisar');
    }

    public function hide(SocialLead $lead, User $staff, bool $hidden = true): void
    {
        $lead->update([
            'hidden_at' => $hidden ? now() : null,
            'hidden_by' => $hidden ? $staff->getKey() : null,
        ]);

        activity()
            ->causedBy($staff)
            ->performedOn($lead->pet)
            ->withProperties(['type' => 'warning', 'social_lead_id' => $lead->getKey()])
            ->log($hidden ? 'ocultó una publicación en redes para revisar' : 'volvió a mostrar una publicación en redes para revisar');
    }

    /**
     * The lost or found post leads can be attached to: active, and run by a
     * family rather than copied from a partner.
     */
    public function openCase(Pet $pet): LostPet|FoundPet|null
    {
        $post = $pet->lostPet ?? $pet->foundPet;

        if ($post === null || $post->status !== PostStatus::ACTIVE->value || $pet->partnerCase() !== null) {
            return null;
        }

        return $post;
    }

    /**
     * Which of the reporter's own searches showed this case, and the photo
     * search's similarity for it.
     *
     * @return array{0: array<int, string>, 1: ?float}
     */
    private function signals(User $reporter, Pet $pet, ?QuickSearch $search, ?PhotoLookup $lookup): array
    {
        $signals = [];
        $score = null;

        if ($search !== null && $search->user_id === $reporter->getKey()
            && collect($search->results ?? [])->contains(fn (array $result): bool => (int) $result['pet_id'] === $pet->getKey())) {
            $signals[] = SocialLeadSignal::Buscador->value;
        }

        if ($lookup !== null && $lookup->user_id === $reporter->getKey()) {
            $hit = collect($lookup->results ?? [])->first(fn (array $result): bool => (int) $result['pet_id'] === $pet->getKey());
            if ($hit !== null) {
                $signals[] = SocialLeadSignal::Photo->value;
                $score = round((float) $hit['score'], 4);
            }
        }

        return [$signals, $score];
    }

    private function reportedToday(User $reporter): int
    {
        return SocialLeadReport::query()
            ->where('user_id', $reporter->getKey())
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    private function aggregate(SocialLead $lead): void
    {
        $reports = $lead->reports()->get();

        $lead->update([
            'certainty' => $reports->reduce(
                fn (SocialLeadCertainty $carry, SocialLeadReport $report): SocialLeadCertainty => $carry->max($report->certainty),
                SocialLeadCertainty::Maybe,
            ),
            'found_by' => $reports->flatMap(fn (SocialLeadReport $report): array => $report->found_by)->unique()->sort()->values()->all(),
            'photo_score' => $reports->max('photo_score'),
            'reports_count' => $reports->count(),
        ]);
    }

    private function bellFamily(LostPet|FoundPet $case, SocialLead $lead, User $reporter): void
    {
        $about = $case instanceof LostPet
            ? ($case->pet_name ?: 'tu mascota')
            : 'la mascota que encontraste';
        $url = route('pet.profile', $case->petable_id).'#vale-la-pena';
        $body = "Alguien cree que esta publicación de {$lead->platformLabel()} puede ser sobre {$about}. Entrá a mirarla.";

        foreach ($case->managers() as $manager) {
            if ($manager->is($reporter)) {
                continue;
            }

            $this->notifier->send($manager, NotificationType::SocialLead, 'Una publicación en redes para revisar', $body, $url);
        }
    }
}
