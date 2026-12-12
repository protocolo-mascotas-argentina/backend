<?php

namespace Tests\Feature;

use App\Console\Commands\GenerateYearlyBalanceReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GenerateYearlyBalanceReport::class)]
class GenerateYearlyBalanceReportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_starts_the_project_at_the_oldest_dated_user(): void
    {
        User::factory()->create(['created_at' => '2021-03-04 10:00:00']);
        User::factory()->create(['created_at' => '2023-01-01 10:00:00']);

        $this->artisan('app:generate-yearly-balance-report')
            ->expectsTable(
                ['Métrica', 'Valor'],
                [
                    ['Días funcionando', number_format((int) now()->parse('2021-03-04 10:00:00')->diffInDays(now())).' días'],
                    ['Fecha de inicio', '2021-03-04'],
                    ['Testimonios recibidos en '.now()->year, '0'],
                ]
            )
            ->assertSuccessful();
    }

    public function test_it_skips_users_without_a_creation_date(): void
    {
        $undated = User::factory()->create();
        User::query()->whereKey($undated->id)->update(['created_at' => null]);
        User::factory()->create(['created_at' => '2022-06-15 10:00:00']);

        $this->artisan('app:generate-yearly-balance-report')
            ->expectsOutputToContain('2022-06-15')
            ->assertSuccessful();
    }

    public function test_it_runs_with_no_users_at_all(): void
    {
        $this->artisan('app:generate-yearly-balance-report')
            ->expectsOutputToContain(now()->format('Y-m-d'))
            ->assertSuccessful();
    }
}
