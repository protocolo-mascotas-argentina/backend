<?php

namespace Tests\Feature\Sponsors;

use App\Console\Commands\Sponsors\NotifySponsorContractEndings;
use App\Console\Commands\Sponsors\RefreshSponsorContracts;
use App\Notifications\SponsorContractEnding;
use App\Utils\Enums\SponsorContractStatus;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\Sponsors\Concerns\BuildsSponsorships;
use Tests\TestCase;

#[CoversClass(RefreshSponsorContracts::class)]
#[CoversClass(NotifySponsorContractEndings::class)]
class SponsorContractSchedulerTest extends TestCase
{
    use BuildsSponsorships;
    use DatabaseTransactions;

    public function test_it_activates_a_scheduled_contract_once_its_start_is_reached(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone, contractAttributes: [
            'status' => SponsorContractStatus::Scheduled,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->artisan(RefreshSponsorContracts::class)->assertSuccessful();

        $this->assertSame(SponsorContractStatus::Active, $contract->fresh()->status);
    }

    public function test_it_expires_contracts_whose_period_ended(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone, contractAttributes: [
            'status' => SponsorContractStatus::Active,
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subMinute(),
        ]);

        $this->artisan(RefreshSponsorContracts::class)->assertSuccessful();

        $this->assertSame(SponsorContractStatus::Expired, $contract->fresh()->status);
    }

    public function test_an_incomplete_scheduled_contract_is_left_alone(): void
    {
        $zone = $this->zone();
        $contract = $this->sponsorship($zone, contractAttributes: [
            'status' => SponsorContractStatus::Scheduled,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addMonth(),
        ]);

        $contract->zones()->detach();

        $this->artisan(RefreshSponsorContracts::class)->assertSuccessful();

        $this->assertSame(SponsorContractStatus::Scheduled, $contract->fresh()->status);
    }

    public function test_it_alerts_the_team_thirty_and_seven_days_before_the_end(): void
    {
        Notification::fake();
        config()->set('services.telegram-bot-api.business_chat_id', '-100');

        $zone = $this->zone();
        $this->sponsorship($zone, contractAttributes: [
            'status' => SponsorContractStatus::Active,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->addDays(30),
        ]);
        $this->sponsorship($this->zone('Hudson'), contractAttributes: [
            'status' => SponsorContractStatus::Active,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->addDays(15),
        ]);

        $this->artisan(NotifySponsorContractEndings::class)->assertSuccessful();

        Notification::assertCount(1);
        Notification::assertSentOnDemand(SponsorContractEnding::class);
    }

    public function test_the_refresh_runs_every_fifteen_minutes(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains((string) $event->command, 'app:refresh-sponsor-contracts'));

        $this->assertNotNull($event);
        $this->assertSame('*/15 * * * *', $event->expression);
    }
}
