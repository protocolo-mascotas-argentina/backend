<?php

namespace App\Services\MatchCase;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Models\User;
use App\Utils\Enums\MatchCaseEventType;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\MatchCaseState;
use Illuminate\Support\Facades\DB;

/**
 * Turns a whitelisted comparison into a case with its two participants, and
 * hands it over to the notifier so both families hear about it right away.
 *
 * Contact details are released before the first email goes out, so the
 * invitation itself already carries the counterpart's phone and mail.
 */
class MatchCaseOpener
{
    public function __construct(
        private readonly MatchCaseRecorder $recorder,
        private readonly MatchCaseNotifier $notifier,
        private readonly MatchCaseContacts $contacts,
    ) {}

    public function open(PetComparison $comparison, ?User $admin, ?string $detail = null): MatchCase
    {
        $matchCase = DB::transaction(function () use ($comparison, $admin): MatchCase {
            $matchCase = MatchCase::create([
                'pet_comparison_id' => $comparison->id,
                'lost_pet_id' => $comparison->lost_pet_id,
                'found_pet_id' => $comparison->found_pet_id,
                'state' => MatchCaseState::Pending,
                'match_percent' => $comparison->match,
                'score' => $comparison->score,
                'distance' => $comparison->distance,
                'whitelisted_at' => now(),
                'whitelisted_by_user_id' => $admin?->id,
                'whitelist_source' => $admin instanceof User ? 'admin' : 'auto',
                'expires_at' => now()->addDays((int) config('biz.match_cases.expiry_days', 14)),
            ]);

            $this->addParticipant($matchCase, MatchCaseRole::Lost, $comparison->lostPet);
            $this->addParticipant($matchCase, MatchCaseRole::Found, $comparison->foundPet);

            return $matchCase;
        });

        $matchCase->load(['participants', 'lostPet.petable', 'foundPet.petable']);

        $this->recorder->record($matchCase, MatchCaseEventType::Whitelisted, $admin, null, [
            'detail' => $detail ?? ($admin instanceof User
                ? 'habilitada manualmente por el equipo'
                : "habilitada automáticamente ({$comparison->votes_balance} votos a favor)"),
            'match' => $comparison->match,
        ]);

        activity()
            ->causedBy($admin)
            ->performedOn($matchCase)
            ->withProperties(['type' => 'info', 'comparison_id' => $comparison->id])
            ->log('habilitó una coincidencia para revisión');

        $this->contacts->reveal($matchCase, $admin);

        $this->notifier->notifyOpened($matchCase);

        return $matchCase;
    }

    private function addParticipant(MatchCase $matchCase, MatchCaseRole $role, LostPet|FoundPet|null $post): void
    {
        $contact = $post?->contact;
        $user = $post?->user;

        $matchCase->participants()->create([
            'role' => $role,
            'user_id' => $user?->id,
            'contact_id' => $contact?->id,
            'email' => $user?->email ?: $contact?->email,
            'mobile' => $contact?->mobile,
            'name' => $user?->name ?: $contact?->fullname,
        ]);
    }
}
