<?php

namespace App\Services\Calcos;

use App\Enums\CalcoAccessState;
use App\Enums\ReputationAction;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoModel;
use App\Models\CalcoPackage;
use App\Models\User;
use App\Services\Reputation\ReputationGate;
use App\Settings\CalcoSettings;
use Illuminate\Database\Eloquent\Collection;

/**
 * Decides what a visitor may do about the calco print files. Every screen
 * that offers the request or the download asks here instead of reading the
 * rules itself.
 *
 * Access is the sum of a person's approved requests still in date; a block
 * overrides all of it. While a request waits for review no other can be
 * sent, and once every printable model is approved there is nothing left to
 * ask for.
 */
class CalcoAccess
{
    public function __construct(
        private CalcoSettings $settings,
        private ReputationGate $reputation,
    ) {}

    public function statusFor(?User $user): CalcoAccessStatus
    {
        if ($user === null) {
            return new CalcoAccessStatus(CalcoAccessState::Guest);
        }

        if ($this->isBlocked($user)) {
            return new CalcoAccessStatus(CalcoAccessState::Blocked);
        }

        $pending = $this->pendingRequest($user);
        $approvedModels = $this->approvedModels($user);
        $canRequest = $pending === null && $this->reputation->allows($user, ReputationAction::RequestCalcos) && $this->requestableModels($user)->isNotEmpty();

        if ($approvedModels->isNotEmpty()) {
            return new CalcoAccessStatus(
                CalcoAccessState::Approved,
                approvedModels: $approvedModels,
                approvedUntil: $user->calcoAccessRequests()->granting()->orderByDesc('approved_until')->first()?->approved_until,
                pendingSince: $pending?->created_at,
                canRequest: $canRequest,
            );
        }

        if ($pending !== null) {
            return new CalcoAccessStatus(CalcoAccessState::Pending, pendingSince: $pending->created_at);
        }

        return new CalcoAccessStatus(CalcoAccessState::CanRequest, canRequest: $canRequest);
    }

    public function isBlocked(User $user): bool
    {
        return $user->calcoAccessBlock()->exists();
    }

    public function pendingRequest(User $user): ?CalcoAccessRequest
    {
        return $user->calcoAccessRequests()->pending()->latest('id')->first();
    }

    /**
     * Printable models the person may download today.
     *
     * @return Collection<int, CalcoModel>
     */
    public function approvedModels(User $user): Collection
    {
        return CalcoModel::query()
            ->printable()
            ->whereHas('accessRequests', fn ($query) => $query
                ->where('calco_access_requests.user_id', $user->id)
                ->granting()
                ->where('calco_access_request_model.approved', true))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Printable models the person could still ask for.
     *
     * @return Collection<int, CalcoModel>
     */
    public function requestableModels(User $user): Collection
    {
        $approvedIds = $this->approvedModels($user)->modelKeys();

        return CalcoModel::query()
            ->printable()
            ->whereNotIn('id', $approvedIds)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Packages the person may still generate this calendar month. Revoked
     * and expired packages count too: the cap is on what was handed out.
     */
    public function packagesLeftThisMonth(User $user): int
    {
        $generated = CalcoPackage::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        return max(0, $this->settings->monthlyPackages - $generated);
    }

    /**
     * Whether a new request can be sent right now.
     */
    public function canRequest(User $user): bool
    {
        return ! $this->isBlocked($user)
            && $this->reputation->allows($user, ReputationAction::RequestCalcos)
            && $this->pendingRequest($user) === null
            && $this->requestableModels($user)->isNotEmpty();
    }
}
