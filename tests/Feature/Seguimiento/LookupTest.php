<?php

namespace Tests\Feature\Seguimiento;

use App\Http\Controllers\Seguimiento\SeguimientoApiController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Services\Seguimiento\UpdatesAggregator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SeguimientoApiController::class)]
#[CoversClass(UpdatesAggregator::class)]
class LookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_summary_for_existing_pet(): void
    {
        $pet = Pet::factory()->create(['name' => 'Luna']);
        LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $response = $this->getJson("/api/seguimiento/lookup/{$pet->id}");

        $response->assertOk();
        $response->assertJsonPath('mmn', $pet->id);
        $response->assertJsonPath('name', 'Luna');
        $response->assertJsonPath('post_type', 'lost');
        $response->assertJsonPath('is_owner', false);
    }

    public function test_returns_404_for_pet_without_post(): void
    {
        $pet = Pet::factory()->create();

        $response = $this->getJson("/api/seguimiento/lookup/{$pet->id}");

        $response->assertNotFound();
    }

    public function test_returns_404_for_nonexistent_pet(): void
    {
        $response = $this->getJson('/api/seguimiento/lookup/9999999');

        $response->assertNotFound();
    }

    public function test_marks_owner_when_authenticated(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create();
        LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->getJson("/api/seguimiento/lookup/{$pet->id}");

        $response->assertOk();
        $response->assertJsonPath('is_owner', true);
    }
}
