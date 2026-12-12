<?php

namespace Tests\Feature;

use App\Http\Controllers\PosterStudioController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PosterStudioController::class)]
class PosterStudioPrefillTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
        Storage::fake('public');
        Storage::fake(config('media-library.disk_name'));
    }

    public function test_guest_cannot_prefill(): void
    {
        $pet = Pet::factory()->create();

        $this->get(route('poster-studio.prefill', $pet))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_prefill(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $pet = Pet::factory()->create();

        $this->actingAs($user)
            ->get(route('poster-studio.prefill', $pet))
            ->assertForbidden();
    }

    public function test_admin_can_prefill_form_from_mmn(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $location = Location::factory()->create([
            'zone' => 'Palermo',
            'city' => 'CABA',
            'state' => 'Buenos Aires',
        ]);
        $contact = Contact::factory()->create(['mobile' => '11-1234-5678']);
        $pet = Pet::factory()->create([
            'name' => 'Toby',
            'gender' => 'M',
            'description' => 'Marrón con mancha blanca en el pecho',
        ]);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'lost_at' => '2026-05-01',
        ]);

        $this->actingAs($user)
            ->getJson(route('poster-studio.prefill', $pet))
            ->assertOk()
            ->assertExactJson([
                'template' => 'perdido',
                'name' => 'Toby',
                'gender' => 'M',
                'zone' => 'Palermo, CABA',
                'province' => 'Buenos Aires',
                'date' => '2026-05-01',
                'phone' => '11-1234-5678',
                'description' => 'Marrón con mancha blanca en el pecho',
                'tags' => [],
                'mmn' => $pet->id,
                'photo_urls' => [],
            ]);
    }

    public function test_prefill_includes_pet_photo_urls(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $pet = Pet::factory()->create();
        $pet->addMedia(UploadedFile::fake()->image('foto.jpg', 800, 800))
            ->toMediaCollection('photos');
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $this->actingAs($user)
            ->getJson(route('poster-studio.prefill', $pet))
            ->assertOk()
            ->assertJsonCount(1, 'photo_urls');
    }

    public function test_prefill_returns_no_photos_when_photo_is_invalid(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $pet = Pet::factory()->create();
        $pet->addMedia(UploadedFile::fake()->image('foto.jpg', 800, 800))
            ->toMediaCollection('photos');
        $pet->markPhotoAsInvalid('Texto sobre la foto');
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $this->actingAs($user)
            ->getJson(route('poster-studio.prefill', $pet))
            ->assertOk()
            ->assertJsonPath('photo_urls', []);
    }

    public function test_prefill_resolves_template_from_post_type(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $pet = Pet::factory()->create();
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        $this->actingAs($user)
            ->getJson(route('poster-studio.prefill', $pet))
            ->assertOk()
            ->assertJsonPath('template', 'encontrado');
    }

    public function test_prefill_returns_404_for_pet_without_post(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $pet = Pet::factory()->create();

        $this->actingAs($user)
            ->getJson(route('poster-studio.prefill', $pet))
            ->assertNotFound();
    }

    public function test_prefill_returns_404_for_unknown_mmn(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('system');

        $this->actingAs($user)
            ->getJson(route('poster-studio.prefill', ['pet' => 999999]))
            ->assertNotFound();
    }
}
