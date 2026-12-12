<?php

namespace Tests\Feature;

use App\Actions\CompletePetAttributes;
use App\Ai\Agents\PetAttributesAgent;
use App\Jobs\CompletePetAttributesJob;
use App\Jobs\ScanComparisonsForPostJob;
use App\Jobs\ScanSightingsForPostJob;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(CompletePetAttributes::class)]
class CompletePetAttributesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'biz.pet_attributes.ai_enabled' => true,
            'biz.pet_attributes.min_confidence' => 6,
            'biz.pet_attributes.text_only_confidence_cap' => 10,
        ]);
    }

    private function petWithoutTraits(array $overrides = []): Pet
    {
        $pet = Pet::factory()->create(array_merge([
            'species' => Species::DOG->value,
            'size' => null,
            'coat_length' => null,
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
        ], $overrides));

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        return $pet;
    }

    public function test_it_fills_every_missing_trait_from_the_agent(): void
    {
        PetAttributesAgent::fake([[
            'size' => 3,
            'size_confidence' => 8,
            'coat_length' => 1,
            'coat_length_confidence' => 9,
            'coat_colors' => ['#000000', '#FFFFFF'],
            'coat_colors_confidence' => 7,
            'notes' => 'Perro mediano de pelo corto.',
        ]]);

        $pet = $this->petWithoutTraits();

        $result = app(CompletePetAttributes::class)->execute($pet);

        $this->assertTrue($result['ai_used']);
        $this->assertSame([], $result['pending_checks']);

        $pet->refresh();
        $this->assertSame(3, $pet->size);
        $this->assertSame(1, $pet->coat_length);
        $this->assertSame('#000000', $pet->coat_color_1);
        $this->assertSame('#FFFFFF', $pet->coat_color_2);
        $this->assertSame('#FFFFFF', $pet->coat_color_3);
    }

    public function test_it_records_which_fields_the_ai_filled(): void
    {
        PetAttributesAgent::fake([[
            'size' => 4,
            'size_confidence' => 9,
            'coat_length' => 0,
            'coat_length_confidence' => 2,
            'coat_colors' => [],
            'coat_colors_confidence' => 0,
        ]]);

        $pet = $this->petWithoutTraits();

        app(CompletePetAttributes::class)->execute($pet);

        $pet->refresh();
        $this->assertNotNull($pet->ai_attributes_at);
        $this->assertArrayHasKey('size', $pet->ai_attributes);
        $this->assertSame(9, $pet->ai_attributes['size']['confidence']);
        $this->assertSame('text', $pet->ai_attributes['size']['source']);
        $this->assertArrayNotHasKey('coat_length', $pet->ai_attributes);
    }

    public function test_it_drops_estimates_below_the_confidence_threshold(): void
    {
        PetAttributesAgent::fake([[
            'size' => 5,
            'size_confidence' => 3,
            'coat_length' => 3,
            'coat_length_confidence' => 3,
            'coat_colors' => ['#000000'],
            'coat_colors_confidence' => 3,
        ]]);

        $pet = $this->petWithoutTraits();

        $result = app(CompletePetAttributes::class)->execute($pet);

        $this->assertSame([], $result['changes']);
        $this->assertCount(3, $result['skipped']);
        $this->assertEqualsCanonicalizing(
            ['size', 'coat_length', 'coat_colors'],
            $result['pending_checks']
        );

        $pet->refresh();
        $this->assertNull($pet->size);
        $this->assertNull($pet->coat_length);
        $this->assertNull($pet->coat_color_1);
        $this->assertNull($pet->ai_attributes_at);
    }

    public function test_it_ignores_the_unknown_sentinels(): void
    {
        PetAttributesAgent::fake([[
            'size' => 0,
            'size_confidence' => 10,
            'coat_length' => -1,
            'coat_length_confidence' => 10,
            'coat_colors' => [],
            'coat_colors_confidence' => 10,
        ]]);

        $pet = $this->petWithoutTraits();

        $result = app(CompletePetAttributes::class)->execute($pet);

        $this->assertSame([], $result['changes']);

        $pet->refresh();
        $this->assertNull($pet->size);
        $this->assertNull($pet->coat_length);
    }

    public function test_it_snaps_off_palette_colors_to_the_nearest_allowed_one(): void
    {
        PetAttributesAgent::fake([[
            'size' => 0,
            'size_confidence' => 0,
            'coat_length' => -1,
            'coat_length_confidence' => 0,
            'coat_colors' => ['#010101', '#FEFEFE', '#010101'],
            'coat_colors_confidence' => 9,
        ]]);

        $pet = $this->petWithoutTraits();

        app(CompletePetAttributes::class)->execute($pet);

        $pet->refresh();
        $this->assertSame('#000000', $pet->coat_color_1);
        $this->assertSame('#FFFFFF', $pet->coat_color_2);
        $this->assertSame('#FFFFFF', $pet->coat_color_3);
    }

    public function test_it_leaves_already_loaded_traits_alone(): void
    {
        PetAttributesAgent::fake([[
            'size' => 5,
            'size_confidence' => 10,
            'coat_length' => 3,
            'coat_length_confidence' => 10,
            'coat_colors' => ['#000000'],
            'coat_colors_confidence' => 10,
        ]]);

        $pet = $this->petWithoutTraits([
            'size' => 2,
            'coat_color_1' => '#808080',
            'coat_color_2' => '#808080',
            'coat_color_3' => '#808080',
        ]);

        $result = app(CompletePetAttributes::class)->execute($pet);

        $this->assertSame(['coat_length'], $result['targets']);

        $pet->refresh();
        $this->assertSame(2, $pet->size);
        $this->assertSame('#808080', $pet->coat_color_1);
        $this->assertSame(3, $pet->coat_length);
    }

    public function test_force_re_estimates_traits_that_already_hold_a_value(): void
    {
        PetAttributesAgent::fake([[
            'size' => 5,
            'size_confidence' => 10,
            'coat_length' => 3,
            'coat_length_confidence' => 10,
            'coat_colors' => ['#A52A2A'],
            'coat_colors_confidence' => 10,
        ]]);

        $pet = $this->petWithoutTraits(['size' => 2]);

        $result = app(CompletePetAttributes::class)->execute($pet, force: true);

        $this->assertEqualsCanonicalizing(['size', 'coat_length', 'coat_colors'], $result['targets']);

        $pet->refresh();
        $this->assertSame(5, $pet->size);
    }

    public function test_text_only_runs_are_capped_below_a_high_threshold(): void
    {
        config([
            'biz.pet_attributes.min_confidence' => 8,
            'biz.pet_attributes.text_only_confidence_cap' => 7,
        ]);

        PetAttributesAgent::fake([[
            'size' => 3,
            'size_confidence' => 10,
            'coat_length' => 1,
            'coat_length_confidence' => 10,
            'coat_colors' => ['#000000'],
            'coat_colors_confidence' => 10,
        ]]);

        $pet = $this->petWithoutTraits();

        $result = app(CompletePetAttributes::class)->execute($pet);

        $this->assertSame('text', $result['source']);
        $this->assertSame([], $result['changes']);

        $pet->refresh();
        $this->assertNull($pet->size);
    }

    public function test_it_reports_the_error_when_the_agent_blows_up(): void
    {
        PetAttributesAgent::fake([new \RuntimeException('provider down')]);

        $pet = $this->petWithoutTraits();

        $result = app(CompletePetAttributes::class)->execute($pet);

        $this->assertFalse($result['ai_used']);
        $this->assertNotNull($result['error']);

        $pet->refresh();
        $this->assertNull($pet->size);
    }

    public function test_it_does_nothing_when_disabled(): void
    {
        config(['biz.pet_attributes.ai_enabled' => false]);

        $pet = $this->petWithoutTraits();

        $result = app(CompletePetAttributes::class)->execute($pet);

        $this->assertFalse($result['ai_used']);
        $this->assertNotNull($result['error']);
    }

    public function test_the_job_logs_the_ai_completion_as_activity(): void
    {
        PetAttributesAgent::fake([[
            'size' => 3,
            'size_confidence' => 9,
            'coat_length' => 1,
            'coat_length_confidence' => 9,
            'coat_colors' => ['#000000'],
            'coat_colors_confidence' => 9,
        ]]);

        $pet = $this->petWithoutTraits();

        (new CompletePetAttributesJob($pet))->handle(app(CompletePetAttributes::class));

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Pet::class,
            'subject_id' => $pet->id,
            'description' => 'completó datos de la mascota con IA',
        ]);
    }

    public function test_the_admin_endpoint_completes_a_single_pet(): void
    {
        Permission::firstOrCreate(['name' => 'edit pet']);

        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        PetAttributesAgent::fake([[
            'size' => 3,
            'size_confidence' => 9,
            'coat_length' => 1,
            'coat_length_confidence' => 9,
            'coat_colors' => ['#000000'],
            'coat_colors_confidence' => 9,
        ]]);

        $pet = $this->petWithoutTraits();

        $this->actingAs($user)
            ->postJson(route('admin.pets.triage.complete', $pet))
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'source' => 'text',
                'is_complete' => true,
            ]);

        $this->assertSame(3, $pet->refresh()->size);
    }

    public function test_the_admin_endpoint_rescans_the_post_when_the_ai_fills_traits(): void
    {
        Queue::fake([ScanComparisonsForPostJob::class, ScanSightingsForPostJob::class]);
        Permission::firstOrCreate(['name' => 'edit pet']);

        /** @var User $user */
        $user = User::factory()->create();
        $user->givePermissionTo('edit pet');

        PetAttributesAgent::fake([[
            'size' => 3,
            'size_confidence' => 9,
            'coat_length' => 1,
            'coat_length_confidence' => 9,
            'coat_colors' => ['#000000'],
            'coat_colors_confidence' => 9,
        ]]);

        $pet = $this->petWithoutTraits();

        $this->actingAs($user)->postJson(route('admin.pets.triage.complete', $pet))->assertOk();

        Queue::assertPushed(ScanComparisonsForPostJob::class, fn (ScanComparisonsForPostJob $job): bool => $job->post->is($pet->lostPet));
        Queue::assertPushed(ScanSightingsForPostJob::class, fn (ScanSightingsForPostJob $job): bool => $job->post->is($pet->lostPet));
    }

    public function test_the_admin_endpoint_is_closed_to_users_without_the_permission(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $pet = $this->petWithoutTraits();

        $this->actingAs($user)
            ->postJson(route('admin.pets.triage.complete', $pet))
            ->assertForbidden();
    }
}
