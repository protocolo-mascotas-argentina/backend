<?php

namespace App\Services\Sponsors;

use App\Models\SponsorContract;
use App\Models\SponsorCreative;
use App\Utils\Enums\SponsorContractStatus;
use App\Utils\Enums\SponsorCreativeStatus;
use Illuminate\Validation\ValidationException;

/**
 * Contract state machine. A contract only becomes servable when the commercial
 * agreement is complete: verified sponsor, valid period, at least one zone, one
 * placement and one approved creative.
 */
class ContractLifecycle
{
    public function __construct(
        private SponsorAudit $audit,
        private SponsorCache $cache,
    ) {}

    /**
     * Reasons the contract cannot be activated, in es-AR.
     *
     * @return array<int, string>
     */
    public function activationProblems(SponsorContract $contract): array
    {
        $problems = [];

        if (! $contract->sponsor->isServable()) {
            $problems[] = __('sponsors.validation.sponsor_must_be_active');
        }

        if ($contract->ends_at <= $contract->starts_at) {
            $problems[] = __('sponsors.validation.invalid_date_range');
        }

        if ($contract->ends_at <= now()) {
            $problems[] = __('sponsors.validation.period_already_ended');
        }

        if ($contract->zones()->count() === 0) {
            $problems[] = __('sponsors.validation.zone_required');
        }

        if ($contract->placements()->count() === 0) {
            $problems[] = __('sponsors.validation.placement_required');
        }

        if ($contract->creatives()->approved()->count() === 0) {
            $problems[] = __('sponsors.validation.creative_required');
        }

        return $problems;
    }

    public function canActivate(SponsorContract $contract): bool
    {
        return $this->activationProblems($contract) === [];
    }

    /**
     * Moves a contract into service, or schedules it when its start date is
     * still ahead.
     *
     * @throws ValidationException
     */
    public function activate(SponsorContract $contract): SponsorContract
    {
        $this->assertTransition($contract, SponsorContractStatus::Active);

        $problems = $this->activationProblems($contract);

        if ($problems !== []) {
            throw ValidationException::withMessages(['status' => $problems]);
        }

        $target = $contract->starts_at > now()
            ? SponsorContractStatus::Scheduled
            : SponsorContractStatus::Active;

        return $this->transition($contract, $target, ['suspended_at' => null]);
    }

    public function suspend(SponsorContract $contract): SponsorContract
    {
        $this->assertTransition($contract, SponsorContractStatus::Suspended);

        return $this->transition($contract, SponsorContractStatus::Suspended, ['suspended_at' => now()]);
    }

    /**
     * Suspended time is not given back: the commercial dates stay untouched.
     */
    public function resume(SponsorContract $contract): SponsorContract
    {
        $this->assertTransition($contract, SponsorContractStatus::Active);

        $problems = $this->activationProblems($contract);

        if ($problems !== []) {
            throw ValidationException::withMessages(['status' => $problems]);
        }

        $target = $contract->starts_at > now()
            ? SponsorContractStatus::Scheduled
            : SponsorContractStatus::Active;

        return $this->transition($contract, $target, ['suspended_at' => null]);
    }

    public function cancel(SponsorContract $contract): SponsorContract
    {
        $this->assertTransition($contract, SponsorContractStatus::Cancelled);

        return $this->transition($contract, SponsorContractStatus::Cancelled, ['cancelled_at' => now()]);
    }

    public function expire(SponsorContract $contract): SponsorContract
    {
        return $this->transition($contract, SponsorContractStatus::Expired);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function transition(SponsorContract $contract, SponsorContractStatus $status, array $extra = []): SponsorContract
    {
        $from = $contract->status;

        $contract->fill(array_merge(['status' => $status], $extra));
        $contract->save();

        $this->audit->record($contract, 'sponsor.contract.status_changed', [
            'before' => ['status' => $from->value],
            'after' => ['status' => $status->value],
        ]);

        $this->cache->flush();

        return $contract;
    }

    /**
     * @throws ValidationException
     */
    private function assertTransition(SponsorContract $contract, SponsorContractStatus $target): void
    {
        if ($contract->status === $target) {
            return;
        }

        if (! $contract->status->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => [__('sponsors.validation.invalid_transition', [
                    'from' => $contract->status->label(),
                    'to' => $target->label(),
                ])],
            ]);
        }
    }

    /**
     * Editing an approved creative sends it back for review and takes it out of
     * service until it is approved again.
     */
    public function returnCreativeToReview(SponsorCreative $creative): void
    {
        $creative->forceFill([
            'status' => SponsorCreativeStatus::PendingReview,
            'approved_at' => null,
            'approved_by' => null,
        ])->save();

        $this->cache->flush();
    }
}
