<?php

namespace Tests\Feature;

use App\Http\Controllers\PosterStudioController;
use App\Jobs\GenerateAiPosterForPetJob;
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
class PosterQuickGenerateAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'system']);
        Storage::fake('public');
        Storage::fake(config('media-library.disk_name'));
        Queue::fake();
        config()->set('biz.poster_studio.ai_image_enabled', true);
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

    public function test_owner_dispatches_ai_generation_job(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);

        $this->actingAs($owner)
            ->postJson(route('pet.poster.generate-ai', $pet))
            ->assertStatus(202)
            ->assertJsonStructure(['submission_uuid', 'status']);

        Queue::assertPushed(GenerateAiPosterForPetJob::class, function (GenerateAiPosterForPetJob $job) use ($pet, $owner) {
            return $job->pet->is($pet) && $job->userId === $owner->id;
        });
    }

    public function test_guest_cannot_generate_ai(): void
    {
        $pet = $this->ownedLostPet(User::factory()->create());

        $this->postJson(route('pet.poster.generate-ai', $pet))
            ->assertUnauthorized();

        Queue::assertNothingPushed();
    }

    public function test_non_owner_cannot_generate_ai(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $stranger = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);

        $this->actingAs($stranger)
            ->postJson(route('pet.poster.generate-ai', $pet))
            ->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_ai_generation_is_blocked_when_disabled(): void
    {
        config()->set('biz.poster_studio.ai_image_enabled', false);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);

        $this->actingAs($owner)
            ->postJson(route('pet.poster.generate-ai', $pet))
            ->assertNotFound();

        Queue::assertNothingPushed();
    }

    public function test_ai_generation_is_blocked_for_invalid_photo(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);
        $pet->markPhotoAsInvalid('Texto sobre la foto');

        $this->actingAs($owner)
            ->postJson(route('pet.poster.generate-ai', $pet))
            ->assertStatus(422);

        Queue::assertNothingPushed();
    }

    public function test_ai_generation_is_blocked_when_limit_reached(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $pet = $this->ownedLostPet($owner);

        PosterImage::factory()->count(5)->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('pet.poster.generate-ai', $pet))
            ->assertStatus(429)
            ->assertJsonPath('limit_reached', true);

        Queue::assertNothingPushed();
    }
}
