<?php

namespace Tests\Unit\Services\Renewal;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Renewal\PostRenewalService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(PostRenewalService::class)]
class PostRenewalServiceTest extends TestCase
{
    private PostRenewalService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-08 12:00:00');

        $this->service = new PostRenewalService;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function lostPetAgeBands(): array
    {
        return [
            'brand new' => [0, 15],
            'day before first band ends' => [29, 15],
            'exactly 30 days old' => [30, 30],
            'mid second band' => [100, 30],
            'day before second band ends' => [179, 30],
            'exactly 180 days old' => [180, 60],
            'day before third band ends' => [364, 60],
            'exactly one year old' => [365, 90],
            'three years old' => [1095, 90],
        ];
    }

    #[DataProvider('lostPetAgeBands')]
    public function test_lost_pet_window_widens_with_post_age(int $ageInDays, int $expectedDays): void
    {
        $lostPet = new LostPet;
        $lostPet->created_at = now()->copy()->subDays($ageInDays);

        $this->assertSame($expectedDays, $this->service->daysFor($lostPet));
    }

    public function test_lost_pet_next_expiry_is_now_plus_window(): void
    {
        $lostPet = new LostPet;
        $lostPet->created_at = now()->copy()->subDays(200);

        $this->assertSame(
            now()->copy()->addDays(60)->toDateTimeString(),
            $this->service->nextExpiryFor($lostPet)->toDateTimeString()
        );
    }

    public function test_lost_pet_without_created_at_uses_first_band(): void
    {
        $this->assertSame(15, $this->service->daysFor(new LostPet));
    }

    public function test_found_pet_window_is_fixed_regardless_of_age(): void
    {
        $recent = new FoundPet;
        $recent->created_at = now()->copy()->subDays(2);

        $old = new FoundPet;
        $old->created_at = now()->copy()->subDays(900);

        $this->assertSame(15, $this->service->daysFor($recent));
        $this->assertSame(15, $this->service->daysFor($old));
    }

    public function test_non_renewable_post_falls_back_to_default_window(): void
    {
        $this->assertSame(15, $this->service->daysFor(new SeenPet));
    }

    public function test_window_label_caps_at_ninety_days_for_posts_over_a_year_old(): void
    {
        $lostPet = new LostPet;
        $lostPet->created_at = now()->copy()->subDays(400);

        $this->assertSame('90 días', $this->service->windowLabelFor($lostPet));
    }

    public function test_window_label_pluralises_days(): void
    {
        $lostPet = new LostPet;
        $lostPet->created_at = now()->copy()->subDays(100);

        $this->assertSame('30 días', $this->service->windowLabelFor($lostPet));
    }
}
