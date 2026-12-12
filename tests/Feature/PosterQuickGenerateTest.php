<?php

namespace Tests\Feature;

use App\Http\Controllers\PosterStudioController;
use App\Jobs\GeneratePosterForPetJob;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PosterImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PosterStudioController::class)]
class PosterQuickGenerateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
        Storage::fake('public');
        Storage::fake(config('media-library.disk_name'));
        Queue::fake();
    }

    private function ownedLostPet(User $owner): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby', 'gender' => 'M']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
        ]);

        return $pet;
    }

    public function test_guest_cannot_generate(): void
    {
        $pet = $this->ownedLostPet(User::factory()->create());

        $this->postJson(route('pet.poster.generate', $pet))
            ->assertUnauthorized();

        Queue::assertNothingPushed();
    }

    public function test_non_owner_cannot_generate(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $stranger = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);

        $this->actingAs($stranger)
            ->postJson(route('pet.poster.generate', $pet))
            ->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_owner_dispatches_generation_job(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);

        $this->actingAs($owner)
            ->postJson(route('pet.poster.generate', $pet))
            ->assertStatus(202)
            ->assertJsonStructure(['submission_uuid', 'status']);

        Queue::assertPushed(GeneratePosterForPetJob::class, function (GeneratePosterForPetJob $job) use ($pet, $owner) {
            return $job->pet->is($pet) && $job->userId === $owner->id;
        });
    }

    public function test_admin_can_generate_for_any_pet(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->givePermissionTo('system');
        $pet = $this->ownedLostPet(User::factory()->create());

        $this->actingAs($admin)
            ->postJson(route('pet.poster.generate', $pet))
            ->assertStatus(202);

        Queue::assertPushed(GeneratePosterForPetJob::class);
    }

    public function test_generation_is_blocked_for_invalid_photo(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);
        $pet->markPhotoAsInvalid('Texto sobre la foto');

        $this->actingAs($owner)
            ->postJson(route('pet.poster.generate', $pet))
            ->assertStatus(422);

        Queue::assertNothingPushed();
    }

    public function test_generation_is_blocked_when_limit_reached(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);

        PosterImage::factory()->count(5)->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('pet.poster.generate', $pet))
            ->assertStatus(429)
            ->assertJsonPath('limit_reached', true);

        Queue::assertNothingPushed();
    }

    public function test_status_reports_pending_then_ready(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);
        $uuid = 'test-submission-uuid';

        $this->actingAs($owner)
            ->getJson(route('pet.poster.status', $pet).'?submission='.$uuid)
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('posters', []);

        PosterImage::factory()->create([
            'user_id' => $owner->id,
            'submission_uuid' => $uuid,
        ]);

        $this->actingAs($owner)
            ->getJson(route('pet.poster.status', $pet).'?submission='.$uuid)
            ->assertOk()
            ->assertJsonPath('status', 'ready')
            ->assertJsonCount(1, 'posters');
    }

    public function test_status_ignores_other_users_posters(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $stranger = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);
        $uuid = 'shared-uuid';

        PosterImage::factory()->create([
            'user_id' => $stranger->id,
            'submission_uuid' => $uuid,
        ]);

        $this->actingAs($owner)
            ->getJson(route('pet.poster.status', $pet).'?submission='.$uuid)
            ->assertOk()
            ->assertJsonPath('status', 'pending');
    }
}
