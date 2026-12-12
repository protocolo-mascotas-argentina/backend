<?php

namespace Tests\Feature;

use App\Ai\Agents\PetFeaturesAgent;
use App\Console\Commands\ExtractPetFeaturesCommand;
use App\Jobs\ExtractPetFeaturesJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostVelita;
use App\Models\SeenPet;
use App\Settings\PetFeatureSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ExtractPetFeaturesCommand::class)]
class ExtractPetFeaturesCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        PetFeatureSettings::fake([
            'enabled' => true,
            'minConfidence' => 7,
            'maxFeatures' => 8,
            'maxPhotos' => 4,
            'candidateCap' => 3000,
        ]);

        Embeddings::fake(fn (EmbeddingsPrompt $prompt): array => array_fill(0, count($prompt->inputs), [1, 0, 0, 0]));

        LostPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        FoundPet::query()->update(['status' => PostStatus::EXPIRED->value]);
        SeenPet::query()->update(['status' => PostStatus::EXPIRED->value]);
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $postClass
     * @param  array<string, mixed>  $post
     */
    private function caseWith(string $postClass, array $post = []): LostPet|FoundPet|SeenPet
    {
        $pet = Pet::factory()->create(['species' => 'D', 'description' => 'Oreja derecha con muesca.']);

        return $postClass::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            ...$post,
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<int, int> pet ids in the order printed
     */
    private function dryRunOrder(array $options = []): array
    {
        Artisan::call('app:extract-pet-features', ['--dry-run' => true, '--limit' => 50, ...$options]);

        preg_match_all('/Mascota #(\d+)/', Artisan::output(), $matches);

        return array_map('intval', $matches[1]);
    }

    public function test_a_limit_is_required_unless_one_pet_is_named(): void
    {
        $this->artisan('app:extract-pet-features')->assertFailed();
    }

    public function test_it_refuses_to_spend_while_switched_off(): void
    {
        PetFeatureSettings::fake(['enabled' => false, 'minConfidence' => 7, 'maxFeatures' => 8, 'maxPhotos' => 4, 'candidateCap' => 3000]);

        $this->artisan('app:extract-pet-features', ['--limit' => 5])->assertFailed();
    }

    public function test_cases_with_a_burning_velita_come_first_then_the_most_recently_active(): void
    {
        $quiet = $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()->subDays(20)]);
        $recent = $this->caseWith(FoundPet::class, ['last_heartbeat_at' => now()->subDay()]);
        $candled = $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()->subDays(40)]);
        $moreCandled = $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()->subDays(50)]);
        $seen = $this->caseWith(SeenPet::class, ['created_at' => now()->subDays(5)]);

        PostVelita::factory()->litFor($candled)->create();
        PostVelita::factory()->litFor($moreCandled)->create();
        PostVelita::factory()->litFor($moreCandled)->create(['lit_at' => now()->subDays(3), 'burns_out_at' => now()->subDay()]);

        $this->assertSame(
            [$moreCandled->petable_id, $candled->petable_id, $recent->petable_id, $seen->petable_id, $quiet->petable_id],
            $this->dryRunOrder()
        );
    }

    public function test_dead_and_closed_cases_stay_out_by_default(): void
    {
        $old = $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()->subDays(200), 'created_at' => now()->subDays(300)]);
        $closed = $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()->subDay(), 'status' => PostStatus::REUNITED->value]);

        $this->assertSame([], $this->dryRunOrder());
        $this->assertSame([$closed->petable_id], $this->dryRunOrder(['--include-closed' => true]));
        $this->assertSame([$old->petable_id], $this->dryRunOrder(['--heartbeat-days' => 400]));
    }

    public function test_it_is_idempotent(): void
    {
        PetFeaturesAgent::fake([['features' => [], 'notes' => '']]);

        $post = $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()]);

        $this->artisan('app:extract-pet-features', ['--limit' => 5, '--sync' => true])->assertSuccessful();
        $this->assertNotNull($post->petable->fresh()->features_extracted_at);

        $this->assertSame([], $this->dryRunOrder());
        $this->assertSame([$post->petable_id], $this->dryRunOrder(['--force' => true]));
        PetFeaturesAgent::assertPromptedTimes(1);
    }

    public function test_it_queues_one_job_per_pet_by_default(): void
    {
        Queue::fake();

        $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()]);
        $this->caseWith(FoundPet::class, ['last_heartbeat_at' => now()]);

        $this->artisan('app:extract-pet-features', ['--limit' => 1])->assertSuccessful();

        Queue::assertPushed(ExtractPetFeaturesJob::class, 1);
    }

    public function test_one_pet_can_be_named_without_a_limit(): void
    {
        Queue::fake();

        $post = $this->caseWith(LostPet::class, ['last_heartbeat_at' => now()->subDays(300), 'created_at' => now()->subDays(300), 'status' => PostStatus::REUNITED->value]);

        $this->artisan('app:extract-pet-features', ['--pet' => $post->petable_id])->assertSuccessful();

        Queue::assertPushed(ExtractPetFeaturesJob::class, fn (ExtractPetFeaturesJob $job): bool => $job->pet->is($post->petable));
    }
}
