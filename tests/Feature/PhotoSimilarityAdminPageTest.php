<?php

namespace Tests\Feature;

use App\Enums\MediaCategory;
use App\Enums\MediaVisibility;
use App\Enums\PhotoSimilarityRunStatus;
use App\Enums\PhotoView;
use App\Http\Controllers\Admin\PhotoSimilarityController;
use App\Http\Requests\Admin\TriggerPhotoSimilarityRequest;
use App\Jobs\ScorePostPhotoSimilarityJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetPhotoEmbedding;
use App\Models\PetPhotoSimilarity;
use App\Models\PetPhotoSimilarityRun;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\PhotoSimilarity\PhotoSimilarityReport;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

#[CoversClass(PhotoSimilarityController::class)]
#[CoversClass(PhotoSimilarityReport::class)]
#[CoversClass(TriggerPhotoSimilarityRequest::class)]
class PhotoSimilarityAdminPageTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'media-library.disk_name' => 'public',
            'biz.media.private_disk' => 'media-private',
            'biz.photo_similarity.embedding_model' => 'gemini-embedding-2',
        ]);

        Storage::fake('public');
        Storage::fake('media-private');

        Permission::findOrCreate('manage posts', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_moderators_see_scored_pairs_next_to_the_engine_verdict(): void
    {
        [$lostPet, $foundPet, $comparison] = $this->makePair('Toby', 'Sin nombre');
        $this->scorePair($lostPet, $foundPet, 0.9312, 0.9312);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index'))
            ->assertOk()
            ->assertSee('Similitud de fotos')
            ->assertSee('Toby')
            ->assertSee('93%')
            ->assertSee('Mismo ángulo: 93%')
            ->assertSee('Motor: 92%')
            ->assertSee(route('pet.matches.show', $comparison), false)
            ->assertSee(route('pet.profile', $lostPet->petable), false)
            ->assertSee(route('pet.profile', $foundPet->petable), false)
            ->assertDontSee(route('admin.pets.edit', $lostPet->petable), false)
            ->assertSee(PhotoView::Face->label());
    }

    public function test_the_minimum_similarity_filter_hides_weaker_pairs(): void
    {
        [$strongLost, $strongFound] = $this->makePair('Fuerte', 'X');
        [$weakLost, $weakFound] = $this->makePair('Debil', 'Y');
        $this->scorePair($strongLost, $strongFound, 0.95);
        $this->scorePair($weakLost, $weakFound, 0.61);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index', ['min' => 80]))
            ->assertOk()
            ->assertSee('Fuerte')
            ->assertDontSee('Debil');
    }

    public function test_the_post_filter_narrows_to_one_lost_post(): void
    {
        [$wantedLost, $wantedFound] = $this->makePair('Buscado', 'X');
        [$otherLost, $otherFound] = $this->makePair('Otro', 'Y');
        $this->scorePair($wantedLost, $wantedFound, 0.7);
        $this->scorePair($otherLost, $otherFound, 0.95);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index', ['pet' => 'MMN '.$wantedLost->petable_id]))
            ->assertOk()
            ->assertSee('Buscado')
            ->assertDontSee('Otro')
            ->assertSee('Quitar filtros');
    }

    public function test_the_post_filter_finds_a_found_post_on_the_counterpart_side(): void
    {
        [$wantedLost, $wantedFound] = $this->makePair('Buscado', 'Rescatado');
        [$otherLost, $otherFound] = $this->makePair('Otro', 'Y');
        $this->scorePair($wantedLost, $wantedFound, 0.7);
        $this->scorePair($otherLost, $otherFound, 0.95);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index', ['pet' => (string) $wantedFound->petable_id]))
            ->assertOk()
            ->assertSee('Rescatado')
            ->assertDontSee('Otro');
    }

    public function test_the_post_filter_explains_an_empty_result(): void
    {
        [$lostPet] = $this->makePair('Toby', 'X');

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index', ['pet' => (string) $lostPet->petable_id]))
            ->assertOk()
            ->assertSee('No hay pares con similitud de fotos calculada para esa mascota.');
    }

    public function test_an_unknown_pet_reference_in_the_filter_is_rejected(): void
    {
        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index', ['pet' => 'MMN 999999999']))
            ->assertSessionHasErrors(['pet']);
    }

    public function test_the_runs_panel_explains_each_outcome(): void
    {
        [$lostPet] = $this->makePair('Toby', 'X');
        PetPhotoSimilarityRun::queueFor($lostPet, PetPhotoSimilarityRun::SOURCE_MANUAL)
            ->update(['status' => PhotoSimilarityRunStatus::Failed, 'error' => 'Embeddings: model not found']);
        PetPhotoSimilarityRun::queueFor($lostPet, PetPhotoSimilarityRun::SOURCE_SUPPORT);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index', ['pet' => (string) $lostPet->petable_id]))
            ->assertOk()
            ->assertSee('Últimas ejecuciones de esta mascota')
            ->assertSee(PhotoSimilarityRunStatus::Failed->label())
            ->assertSee('Embeddings: model not found')
            ->assertSee(PhotoSimilarityRunStatus::Queued->label())
            ->assertSee(PhotoSimilarityRunStatus::Queued->hint())
            ->assertSee('MMN '.$lostPet->petable_id);
    }

    public function test_stats_count_embedded_and_rejected_photos(): void
    {
        $pet = Pet::factory()->create();
        PetPhotoEmbedding::create(['media_id' => 9001, 'pet_id' => $pet->id, 'model' => 'gemini-embedding-2', 'view' => 'side', 'pet_visible' => true, 'vector' => 'abcd', 'tokens' => 250]);
        PetPhotoEmbedding::create(['media_id' => 9002, 'pet_id' => $pet->id, 'model' => 'gemini-embedding-2', 'view' => 'partial', 'pet_visible' => false]);

        $stats = app(PhotoSimilarityReport::class)->stats();

        $this->assertSame(1, $stats['embedded']);
        $this->assertSame(1, $stats['rejected']);
        $this->assertSame(250, $stats['tokens']);
        $this->assertSame([['label' => PhotoView::Side->label(), 'total' => 1]], $stats['views']);
    }

    public function test_restricted_photos_are_not_shown_to_moderators_without_media_permission(): void
    {
        [$lostPet, $foundPet] = $this->makePair('Toby', 'X');
        $restricted = $this->attachPhoto($lostPet->petable, MediaVisibility::Staff);
        $this->scorePair($lostPet, $foundPet, 0.9, lostMedia: $restricted);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index'))
            ->assertOk()
            ->assertSee('Foto no disponible')
            ->assertDontSee('/media/'.$restricted->id, false);
    }

    public function test_public_best_photos_are_rendered(): void
    {
        [$lostPet, $foundPet] = $this->makePair('Toby', 'X');
        $public = $this->attachPhoto($lostPet->petable, MediaVisibility::Everyone);
        $this->scorePair($lostPet, $foundPet, 0.9, lostMedia: $public);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index'))
            ->assertOk()
            ->assertSee($public->getUrl(), false);
    }

    public function test_the_page_warns_when_the_feature_is_disabled(): void
    {
        config(['biz.photo_similarity.enabled' => false]);

        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index'))
            ->assertOk()
            ->assertSee('PHOTO_SIMILARITY_ENABLED')
            ->assertSee('Todavía no hay pares');
    }

    public function test_users_without_permission_are_forbidden(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.photo-similarity.index'))
            ->assertForbidden();
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->moderator())
            ->get(route('admin.photo-similarity.index', ['min' => 150, 'kind' => 'otro']))
            ->assertSessionHasErrors(['min', 'kind']);
    }

    public function test_moderators_can_queue_a_forced_calculation_for_a_post(): void
    {
        Queue::fake();
        config(['biz.photo_similarity.enabled' => true]);
        [, $foundPet] = $this->makePair('Toby', 'X');

        $this->actingAs($this->moderator())
            ->from(route('admin.photo-similarity.index'))
            ->post(route('admin.photo-similarity.trigger'), ['pet' => 'MMN '.$foundPet->petable_id])
            ->assertRedirect(route('admin.photo-similarity.index', ['pet' => $foundPet->petable_id, 'sort' => 'recent']))
            ->assertSessionHas('success');

        $run = PetPhotoSimilarityRun::query()->latest('id')->firstOrFail();
        $this->assertSame(PhotoSimilarityRunStatus::Queued, $run->status);
        $this->assertSame(PetPhotoSimilarityRun::SOURCE_MANUAL, $run->source);
        $this->assertNotNull($run->triggered_by_user_id);

        Queue::assertPushedOn('photo-similarity', ScorePostPhotoSimilarityJob::class, fn (ScorePostPhotoSimilarityJob $job): bool => $job->force && $job->post->is($foundPet) && $job->runId === $run->id);
        $this->assertDatabaseHas('activity_log', ['description' => 'solicitó el cálculo de similitud de fotos', 'subject_id' => $foundPet->id]);
    }

    public function test_the_trigger_refuses_when_the_feature_is_disabled(): void
    {
        Queue::fake();
        config(['biz.photo_similarity.enabled' => false]);
        [$lostPet] = $this->makePair('Toby', 'X');

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.trigger'), ['pet' => (string) $lostPet->petable_id])
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_the_trigger_rejects_a_post_that_does_not_exist(): void
    {
        Queue::fake();
        config(['biz.photo_similarity.enabled' => true]);

        $this->actingAs($this->moderator())
            ->post(route('admin.photo-similarity.trigger'), ['pet' => 'MMN 999999999'])
            ->assertSessionHasErrors(['pet']);

        Queue::assertNothingPushed();
    }

    public function test_the_trigger_is_closed_to_users_without_permission(): void
    {
        Queue::fake();
        [$lostPet] = $this->makePair('Toby', 'X');

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->post(route('admin.photo-similarity.trigger'), ['pet' => (string) $lostPet->petable_id])
            ->assertForbidden();

        Queue::assertNothingPushed();
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }

    /**
     * @return array{0: LostPet, 1: FoundPet, 2: PetComparison}
     */
    private function makePair(string $lostName, string $foundName): array
    {
        $lostPet = LostPet::factory()->create([
            'petable_id' => Pet::factory()->create(['name' => $lostName]),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'supports_count' => 2,
        ]);

        $foundPet = FoundPet::factory()->create([
            'petable_id' => Pet::factory()->create(['name' => $foundName]),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $comparison = PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);

        return [$lostPet->refresh(), $foundPet->refresh(), $comparison];
    }

    private function scorePair(LostPet $lostPet, FoundPet $foundPet, float $score, ?float $sameViewScore = null, ?Media $lostMedia = null): PetPhotoSimilarity
    {
        return PetPhotoSimilarity::create([
            'lost_pet_id' => $lostPet->id,
            'counterpart_type' => $foundPet->getMorphClass(),
            'counterpart_id' => $foundPet->id,
            'model' => 'gemini-embedding-2',
            'score' => $score,
            'same_view_score' => $sameViewScore,
            'best_lost_media_id' => $lostMedia?->id,
            'best_views' => 'face/face',
            'compared_pairs' => 1,
            'same_view_pairs' => $sameViewScore === null ? 0 : 1,
        ]);
    }

    private function attachPhoto(Pet $pet, MediaVisibility $visibility): Media
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);
        $content = ob_get_clean();
        imagedestroy($image);

        return $pet->addMediaFromString($content)
            ->usingFileName('photo-'.uniqid().'.jpg')
            ->withCustomProperties([
                MediaClassification::KEY_CATEGORY => MediaCategory::PetPhoto->value,
                MediaClassification::KEY_VISIBILITY => $visibility->value,
            ])
            ->toMediaCollection('photos');
    }
}
