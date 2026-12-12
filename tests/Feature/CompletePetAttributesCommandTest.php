<?php

namespace Tests\Feature;

use App\Ai\Agents\PetAttributesAgent;
use App\Console\Commands\CompletePetAttributesCommand;
use App\Jobs\CompletePetAttributesJob;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CompletePetAttributesCommand::class)]
class CompletePetAttributesCommandTest extends TestCase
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

    private function petMissingTraits(): Pet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'size' => null,
            'coat_length' => null,
            'coat_color_1' => null,
            'coat_color_2' => null,
            'coat_color_3' => null,
        ]);

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        return $pet;
    }

    public function test_it_queues_the_pets_missing_traits(): void
    {
        Queue::fake();

        $pet = $this->petMissingTraits();

        $this->artisan('app:complete-pet-attributes', ['--pet' => $pet->id])
            ->assertExitCode(0);

        Queue::assertPushed(
            CompletePetAttributesJob::class,
            fn (CompletePetAttributesJob $job): bool => $job->pet->is($pet)
        );
    }

    public function test_dry_run_queues_nothing(): void
    {
        Queue::fake();

        $pet = $this->petMissingTraits();

        $this->artisan('app:complete-pet-attributes', ['--pet' => $pet->id, '--dry-run' => true])
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function test_sync_mode_writes_the_traits_inline(): void
    {
        PetAttributesAgent::fake([[
            'size' => 4,
            'size_confidence' => 9,
            'coat_length' => 2,
            'coat_length_confidence' => 9,
            'coat_colors' => ['#000000'],
            'coat_colors_confidence' => 9,
        ]]);

        $pet = $this->petMissingTraits();

        $this->artisan('app:complete-pet-attributes', ['--pet' => $pet->id, '--sync' => true])
            ->assertExitCode(0);

        $pet->refresh();
        $this->assertSame(4, $pet->size);
        $this->assertSame(2, $pet->coat_length);
        $this->assertSame('#000000', $pet->coat_color_1);
    }

    public function test_it_fails_when_the_feature_is_disabled(): void
    {
        config(['biz.pet_attributes.ai_enabled' => false]);

        $this->artisan('app:complete-pet-attributes')->assertExitCode(1);
    }
}
