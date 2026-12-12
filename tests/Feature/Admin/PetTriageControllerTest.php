<?php

namespace Tests\Feature\Admin;

use App\Actions\RescanPetMatches;
use App\Enums\CaseType;
use App\Http\Controllers\Admin\PetTriageController;
use App\Jobs\ScanComparisonsForPostJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetTriageController::class)]
#[CoversClass(RescanPetMatches::class)]
class PetTriageControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_index_lists_lost_found_and_seen_with_missing_triage_fields(): void
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        $lostPetModel = Pet::factory()->create([
            'size' => null,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $lostPetModel->id,
        ]);

        $foundPetModel = Pet::factory()->create([
            'size' => 3,
            'coat_length' => null,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ]);

        FoundPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $foundPetModel->id,
        ]);

        $seenPetModel = Pet::factory()->create([
            'size' => null,
            'coat_length' => null,
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
        ]);

        SeenPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $seenPetModel->id,
        ]);

        $completeSeenPetModel = Pet::factory()->create([
            'size' => 2,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ]);

        SeenPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $completeSeenPetModel->id,
        ]);

        $petWithPrimaryColorOnly = Pet::factory()->create([
            'size' => 3,
            'coat_length' => 2,
            'coat_color_1' => '#000000',
            'coat_color_2' => null,
            'coat_color_3' => null,
        ]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $petWithPrimaryColorOnly->id,
        ]);

        $completeLostPetModel = Pet::factory()->create([
            'size' => 2,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $completeLostPetModel->id,
        ]);

        $response = $this->actingAs($user)->get(route('admin.pets.triage.index'));

        $response->assertOk();
        $response->assertViewHas('pets', function ($paginator) use (
            $lostPetModel,
            $foundPetModel,
            $seenPetModel,
            $completeSeenPetModel,
            $petWithPrimaryColorOnly,
            $completeLostPetModel
        ): bool {
            $ids = collect($paginator->items())->pluck('id');

            return $ids->contains($lostPetModel->id)
                && $ids->contains($foundPetModel->id)
                && $ids->contains($seenPetModel->id)
                && ! $ids->contains($completeSeenPetModel->id)
                && ! $ids->contains($petWithPrimaryColorOnly->id)
                && ! $ids->contains($completeLostPetModel->id);
        });
    }

    public function test_patch_updates_size_and_logs_activity(): void
    {
        Permission::firstOrCreate(['name' => 'edit pet']);

        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        $pet = Pet::factory()->create([
            'size' => null,
            'coat_length' => 2,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ]);

        $response = $this->actingAs($user)->patchJson(route('admin.pets.triage.patch', $pet), [
            'check' => 'size',
            'data' => [
                'size' => 4,
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => 'ok',
            'is_complete' => true,
            'pending_checks' => [],
        ]);

        $pet->refresh();
        $this->assertSame(4, $pet->size);

        $activity = Activity::query()
            ->where('subject_type', Pet::class)
            ->where('subject_id', $pet->id)
            ->where('causer_id', $user->id)
            ->latest()
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame('actualizó datos desde triage de mascotas', $activity->description);
        $this->assertSame('triage', $activity->properties['type']);
        $this->assertSame('size', $activity->properties['check']);
    }

    public function test_patching_a_found_pets_traits_rescans_its_matches(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class, ScanSightingsForPostJob::class]);
        $foundPet = FoundPet::factory()->create();
        $foundPet->petable->update(['size' => null]);

        $this->actingAs($this->editor())->patchJson(route('admin.pets.triage.patch', $foundPet->petable), [
            'check' => 'size',
            'data' => ['size' => 4],
        ])->assertOk();

        Queue::assertPushed(ScanComparisonsForPostJob::class, fn (ScanComparisonsForPostJob $job): bool => $job->post->is($foundPet));
        Queue::assertNotPushed(ScanSightingsForPostJob::class);
    }

    public function test_patching_a_lost_pets_traits_rescans_both_found_and_seen_matches(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class, ScanSightingsForPostJob::class]);
        $lostPet = LostPet::factory()->create();
        $lostPet->petable->update(['size' => null]);

        $this->actingAs($this->editor())->patchJson(route('admin.pets.triage.patch', $lostPet->petable), [
            'check' => 'size',
            'data' => ['size' => 4],
        ])->assertOk();

        Queue::assertPushed(ScanComparisonsForPostJob::class, fn (ScanComparisonsForPostJob $job): bool => $job->post->is($lostPet));
        Queue::assertPushed(ScanSightingsForPostJob::class, fn (ScanSightingsForPostJob $job): bool => $job->post->is($lostPet));
    }

    public function test_patching_a_seen_pets_traits_rescans_its_sightings(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class, ScanSightingsForPostJob::class]);
        $seenPet = SeenPet::factory()->create();
        $seenPet->petable->update(['size' => null]);

        $this->actingAs($this->editor())->patchJson(route('admin.pets.triage.patch', $seenPet->petable), [
            'check' => 'size',
            'data' => ['size' => 4],
        ])->assertOk();

        Queue::assertPushed(ScanSightingsForPostJob::class, fn (ScanSightingsForPostJob $job): bool => $job->post->is($seenPet));
        Queue::assertNotPushed(ScanComparisonsForPostJob::class);
    }

    public function test_a_patch_that_changes_nothing_does_not_rescan(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class, ScanSightingsForPostJob::class]);
        $foundPet = FoundPet::factory()->create();
        $foundPet->petable->update(['size' => 4]);

        $this->actingAs($this->editor())->patchJson(route('admin.pets.triage.patch', $foundPet->petable), [
            'check' => 'size',
            'data' => ['size' => 4],
        ])->assertOk();

        Queue::assertNothingPushed();
    }

    public function test_patch_validates_payload_for_selected_check(): void
    {
        Permission::firstOrCreate(['name' => 'edit pet']);

        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        $pet = Pet::factory()->create([
            'size' => null,
            'coat_length' => 2,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ]);

        $response = $this->actingAs($user)->patchJson(route('admin.pets.triage.patch', $pet), [
            'check' => 'size',
            'data' => [
                'size' => 9,
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['size']);
    }

    public function test_patch_requires_authentication(): void
    {
        $pet = Pet::factory()->create();

        $response = $this->patchJson(route('admin.pets.triage.patch', $pet), [
            'check' => 'size',
            'data' => [
                'size' => 3,
            ],
        ]);

        $response->assertUnauthorized();
    }

    public function test_index_can_filter_by_a_single_missing_check(): void
    {
        $user = $this->userWhoCanViewPets();

        $missingSize = $this->makeCase(LostPet::class, ['size' => null]);
        $missingCoatLength = $this->makeCase(FoundPet::class, ['coat_length' => null]);

        $response = $this->actingAs($user)->get(route('admin.pets.triage.index', ['check' => 'size']));

        $response->assertOk()
            ->assertViewHas('currentCheck', 'size');

        $ids = collect($response->viewData('pets')->items())->pluck('id');

        $this->assertTrue($ids->contains($missingSize->id));
        $this->assertFalse($ids->contains($missingCoatLength->id));
    }

    public function test_index_ignores_an_unknown_check_filter(): void
    {
        $user = $this->userWhoCanViewPets();

        $missingSize = $this->makeCase(LostPet::class, ['size' => null]);
        $missingCoatLength = $this->makeCase(FoundPet::class, ['coat_length' => null]);

        $response = $this->actingAs($user)->get(route('admin.pets.triage.index', ['check' => 'inventado']));

        $response->assertOk()
            ->assertViewHas('currentCheck', null);

        $ids = collect($response->viewData('pets')->items())->pluck('id');

        $this->assertTrue($ids->contains($missingSize->id));
        $this->assertTrue($ids->contains($missingCoatLength->id));
    }

    public function test_index_counts_pending_cases_per_check(): void
    {
        $user = $this->userWhoCanViewPets();

        $this->makeCase(LostPet::class, ['size' => null]);
        $this->makeCase(FoundPet::class, ['size' => null]);
        $this->makeCase(SeenPet::class, ['coat_length' => null]);
        $this->makeCase(LostPet::class, ['coat_color_1' => null]);
        $this->makeCase(LostPet::class, []);

        $pending = $this->actingAs($user)
            ->get(route('admin.pets.triage.index'))
            ->assertOk()
            ->viewData('pendingByCheck');

        $this->assertSame(2, $pending['size']);
        $this->assertSame(1, $pending['coat_length']);
        $this->assertSame(1, $pending['coat_colors']);
    }

    public function test_index_exposes_the_case_type_and_photos_of_every_pet(): void
    {
        $user = $this->userWhoCanViewPets();

        $lost = $this->makeCase(LostPet::class, ['size' => null]);
        $found = $this->makeCase(FoundPet::class, ['size' => null]);
        $seen = $this->makeCase(SeenPet::class, ['size' => null]);

        $response = $this->actingAs($user)->get(route('admin.pets.triage.index'));

        $response->assertOk();

        $caseTypes = $response->viewData('petCaseTypes');

        $this->assertSame(CaseType::Lost, $caseTypes[$lost->id]);
        $this->assertSame(CaseType::Found, $caseTypes[$found->id]);
        $this->assertSame(CaseType::Seen, $caseTypes[$seen->id]);

        $this->assertSame([], $response->viewData('petPhotos')[$seen->id]);
    }

    /**
     * @param  class-string<FoundPet|LostPet|SeenPet>  $postType
     * @param  array<string, mixed>  $attributes
     */
    private function makeCase(string $postType, array $attributes): Pet
    {
        $pet = Pet::factory()->create(array_merge([
            'size' => 3,
            'coat_length' => 1,
            'coat_color_1' => '#000000',
            'coat_color_2' => '#FFFFFF',
            'coat_color_3' => '#808080',
        ], $attributes));

        $postType::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        return $pet;
    }

    private function userWhoCanViewPets(): User
    {
        Permission::firstOrCreate(['name' => 'view pet']);

        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo('view pet');

        return $user;
    }

    private function editor(): User
    {
        Permission::firstOrCreate(['name' => 'edit pet']);

        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        return $user;
    }
}
