<?php

namespace Tests\Unit\Services\Process\AgeEstimator;

use App\Services\Process\AgeEstimator\AgeEstimator;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(\App\Services\Process\AgeEstimator\AgeEstimator::class)]
class AgeEstimatorTest extends TestCase
{
    public function test_it_calculates_pet_age_in_years(): void
    {
        $ageEstimator = resolve(AgeEstimator::class);

        $date = Carbon::parse('2024-02-01');

        $petDoB = $ageEstimator
            ->withRefDate($date)
            ->estimate('Y')
            ->calculate(5, 'Y')
            ->get();

        $this->assertEquals(Carbon::parse('2019-02-01T00:00:00.000000-0300'), $petDoB);
    }

    public function test_it_calculates_pet_age_in_months(): void
    {
        $ageEstimator = resolve(AgeEstimator::class);

        $date = Carbon::parse('2024-02-01');

        $petDoB = $ageEstimator
            ->withRefDate($date)
            ->estimate('Y')
            ->calculate(5, 'M')
            ->get();

        $this->assertEquals(Carbon::parse('2023-09-01T00:00:00.000000-0300'), $petDoB);
    }

    public function test_it_estimates_pet_age_from_range_young_puppy(): void
    {
        $ageEstimator = resolve(AgeEstimator::class);

        $date = Carbon::parse('2024-02-01');

        $petDoB = $ageEstimator
            ->withRefDate($date)
            ->estimate('P')
            ->get();

        $this->assertEquals(Carbon::parse('2023-02-01T00:00:00.000000-0300'), $petDoB);
    }

    public function test_it_estimates_pet_age_from_range_young_adult(): void
    {
        $ageEstimator = resolve(AgeEstimator::class);

        $date = Carbon::parse('2024-02-01');

        $petDoB = $ageEstimator
            ->withRefDate($date)
            ->estimate('Y')
            ->get();

        $this->assertEquals(Carbon::parse('2022-02-01T00:00:00.000000-0300'), $petDoB);
    }

    public function test_it_calculates_without_estimate(): void
    {
        $ageEstimator = resolve(AgeEstimator::class);

        $date = Carbon::parse('2024-02-01');

        $petDoB = $ageEstimator
            ->withRefDate($date)
            ->calculate(5, 'Y')
            ->get();

        $this->assertEquals(Carbon::parse('2019-02-01T00:00:00.000000-0300'), $petDoB);
    }

    public function test_it_calculates_with_empty_estimate(): void
    {
        $ageEstimator = resolve(AgeEstimator::class);

        $date = Carbon::parse('2024-02-01');

        $petDoB = $ageEstimator
            ->withRefDate($date)
            ->estimate('')
            ->calculate(5, 'Y')
            ->get();

        $this->assertEquals(Carbon::parse('2019-02-01T00:00:00.000000-0300'), $petDoB);
    }

    public function test_it_calculates_pet_age_in_years_prioritizes_precision(): void
    {
        $ageEstimator = resolve(AgeEstimator::class);

        $date = Carbon::parse('2024-02-01');

        $petDoB = $ageEstimator
            ->withRefDate($date)
            ->estimate('M')
            ->calculate(8, 'Y')
            ->get();

        $this->assertEquals(Carbon::parse('2016-02-01T00:00:00.000000-0300'), $petDoB);
    }
}
