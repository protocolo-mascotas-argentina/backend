<?php

namespace Tests\Feature;

use App\Ai\Agents\HuellarAgent;
use App\Enums\AiUsageContext;
use App\Http\Controllers\Admin\HuellarFetchController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(HuellarFetchController::class)]
class HuellarFetchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media-library.disk_name' => 'public']);
    }

    private function createPetSetup(): array
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();
        $pet = Pet::factory()->create(['name' => 'TestPet']);

        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return compact('user', 'pet', 'lostPet');
    }

    private function createAdminWithSystemPermission(): User
    {
        Permission::findOrCreate('system');

        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        return $admin;
    }

    public function test_admin_can_fetch_huellar_details(): void
    {
        HuellarAgent::fake([$this->agentAnswer()]);

        ['pet' => $pet] = $this->createPetSetup();

        // Add a media file to the pet
        $pet->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.fetch', $pet));

        $response->assertOk();
        $response->assertJson(['status' => 'success']);
    }

    public function test_huellar_data_persists_in_database(): void
    {
        HuellarAgent::fake([$this->agentAnswer(['size' => 4, 'tail_length' => '0', 'collar_color' => 'none'])]);

        ['pet' => $pet] = $this->createPetSetup();
        $pet->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->postJson(route('pet.huellar.fetch', $pet));

        $pet->refresh();
        $this->assertSame(4, data_get($pet->huellar_details, 'data.size'));
        $this->assertSame(0, data_get($pet->huellar_details, 'data.tail_length'));
        $this->assertNull(data_get($pet->huellar_details, 'data.collar_color'));
        $this->assertNull(data_get($pet->huellar_details, 'data.collar_description'));
        $this->assertSame(['black', 'white'], data_get($pet->huellar_details, 'data.coat_colors'));
        HuellarAgent::assertPrompted(fn ($prompt): bool => count($prompt->attachments) === 1);
    }

    public function test_activity_log_is_recorded(): void
    {
        HuellarAgent::fake([$this->agentAnswer()]);

        ['pet' => $pet] = $this->createPetSetup();
        $pet->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $this->actingAs($admin)->postJson(route('pet.huellar.fetch', $pet));

        $activity = Activity::where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->where('causer_id', $admin->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals('Consultó detalles en Huellar', $activity->description);
    }

    public function test_regular_user_gets_403(): void
    {
        ['pet' => $pet] = $this->createPetSetup();

        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)->postJson(route('pet.huellar.fetch', $pet));

        $response->assertForbidden();
    }

    public function test_unauthenticated_user_gets_forbidden(): void
    {
        ['pet' => $pet] = $this->createPetSetup();

        $response = $this->postJson(route('pet.huellar.fetch', $pet));

        $response->assertForbidden();
    }

    public function test_pet_details_are_sent_with_the_photos_and_usage_is_recorded(): void
    {
        HuellarAgent::fake([$this->agentAnswer()]);

        ['pet' => $pet] = $this->createPetSetup();
        $pet->update(['description' => 'Tiene una mancha blanca en el pecho']);
        $pet->addMedia($this->createTempImage())->toMediaCollection('photos');

        $this->actingAs($this->createAdminWithSystemPermission())
            ->postJson(route('pet.huellar.fetch', $pet))
            ->assertOk();

        HuellarAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'mancha blanca en el pecho'));
        $this->assertDatabaseHas('ai_usages', [
            'context' => AiUsageContext::Huellar->value,
            'subject_type' => $pet->getMorphClass(),
            'subject_id' => $pet->id,
        ]);
    }

    public function test_disabled_switch_skips_the_ai(): void
    {
        config(['biz.huellar.ai_enabled' => false]);
        HuellarAgent::fake();

        ['pet' => $pet] = $this->createPetSetup();
        $pet->addMedia($this->createTempImage())->toMediaCollection('photos');

        $this->actingAs($this->createAdminWithSystemPermission())
            ->postJson(route('pet.huellar.fetch', $pet))
            ->assertStatus(400)
            ->assertJson(['status' => 'error', 'msg' => 'Huellar está deshabilitado']);

        HuellarAgent::assertNeverPrompted();
    }

    public function test_api_failure_returns_error(): void
    {
        HuellarAgent::fake(fn () => throw new \RuntimeException('provider down'));

        ['pet' => $pet] = $this->createPetSetup();
        $pet->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.fetch', $pet));

        $response->assertStatus(400);
        $response->assertJson(['status' => 'error']);

        $pet->refresh();
        $this->assertNull($pet->huellar_details);
    }

    public function test_pet_without_photos_returns_error(): void
    {
        HuellarAgent::fake();

        ['pet' => $pet] = $this->createPetSetup();

        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.fetch', $pet));

        $response->assertStatus(400);
        $response->assertJson(['status' => 'error', 'msg' => 'La mascota no tiene fotos disponibles']);
        HuellarAgent::assertNeverPrompted();
    }

    public function test_existing_data_can_be_overwritten(): void
    {
        HuellarAgent::fake([$this->agentAnswer(['size' => 4, 'tail_length' => '0', 'collar_color' => 'none'])]);

        ['pet' => $pet] = $this->createPetSetup();
        $pet->huellar_details = ['breed' => 'Unknown', 'confidence' => 0.1];
        $pet->save();

        $pet->addMedia($this->createTempImage())->toMediaCollection('photos');

        $admin = $this->createAdminWithSystemPermission();

        $response = $this->actingAs($admin)->postJson(route('pet.huellar.fetch', $pet));

        $response->assertOk();

        $pet->refresh();
        $this->assertSame(4, data_get($pet->huellar_details, 'data.size'));
        $this->assertArrayNotHasKey('breed', $pet->huellar_details);
    }

    /**
     * @return array<string, mixed>
     */
    private function agentAnswer(array $overrides = []): array
    {
        return array_merge([
            'species' => 'D',
            'gender' => 'M',
            'age_estimate' => 'A',
            'size' => 3,
            'coat_colors' => ['black', 'white'],
            'coat_length' => 1,
            'coat_type' => 'Smooth',
            'tail_length' => 'unknown',
            'eyes_color' => 'deep_brown',
            'distinctive_characteristics' => ['Orejas caídas'],
            'natural_description' => 'Perro mediano negro y blanco.',
            'collar' => 'No',
            'collar_color' => 'none',
            'collar_description' => '',
        ], $overrides);
    }

    private function createTempImage(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'huellar_test_').'.jpg';
        $image = imagecreatetruecolor(100, 100);
        imagejpeg($image, $path);
        imagedestroy($image);

        return $path;
    }
}
