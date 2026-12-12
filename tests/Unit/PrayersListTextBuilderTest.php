<?php

namespace Tests\Unit;

use App\Models\Location;
use App\Models\LostPet;
use App\Services\Prayers\PrayersListTextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PrayersListTextBuilder::class)]
class PrayersListTextBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_includes_province_only_in_each_listing(): void
    {
        $location = Location::factory()->create([
            'state' => 'Cordoba',
            'zone' => 'Villa Urquiza',
            'postal_code' => '5000',
        ]);

        $lostPet = LostPet::factory()->for($location, 'location')->create([
            'pet_name' => 'Luna',
            'lost_at' => now()->subDays(3),
        ]);

        $text = (new PrayersListTextBuilder)->build(collect([$lostPet]));

        $this->assertStringContainsString(', Cordoba', $text);
        $this->assertStringNotContainsString('Villa Urquiza', $text);
        $this->assertStringNotContainsString('5000', $text);
    }
}
