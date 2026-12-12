<?php

namespace Tests\Unit\Utils\Enums;

use App\Utils\Enums\SponsorContractStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SponsorContractStatus::class)]
class SponsorContractStatusTest extends TestCase
{
    public function test_draft_can_be_scheduled_activated_or_cancelled(): void
    {
        $draft = SponsorContractStatus::Draft;

        $this->assertTrue($draft->canTransitionTo(SponsorContractStatus::Active));
        $this->assertTrue($draft->canTransitionTo(SponsorContractStatus::Scheduled));
        $this->assertTrue($draft->canTransitionTo(SponsorContractStatus::Cancelled));
        $this->assertFalse($draft->canTransitionTo(SponsorContractStatus::Expired));
    }

    public function test_a_suspended_contract_can_resume_or_be_cancelled(): void
    {
        $suspended = SponsorContractStatus::Suspended;

        $this->assertTrue($suspended->canTransitionTo(SponsorContractStatus::Active));
        $this->assertTrue($suspended->canTransitionTo(SponsorContractStatus::Cancelled));
    }

    public function test_cancellation_and_expiry_are_terminal(): void
    {
        $this->assertSame([], SponsorContractStatus::Cancelled->allowedTransitions());
        $this->assertSame([], SponsorContractStatus::Expired->allowedTransitions());
        $this->assertFalse(SponsorContractStatus::Cancelled->canTransitionTo(SponsorContractStatus::Active));
    }
}
