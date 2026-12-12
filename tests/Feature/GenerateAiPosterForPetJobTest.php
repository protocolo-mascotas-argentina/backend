<?php

namespace Tests\Feature;

use App\Actions\GenerateAiPoster;
use App\Enums\PosterTemplate;
use App\Events\PosterGenerated;
use App\Jobs\GenerateAiPosterForPetJob;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PosterImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Image as AiImage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GenerateAiPosterForPetJob::class)]
class GenerateAiPosterForPetJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake(config('media-library.disk_name'));
        Event::fake([PosterGenerated::class]);
    }

    private function lostPetWithPhoto(User $owner): Pet
    {
        $pet = Pet::factory()->create([
            'name' => 'Toby',
            'gender' => 'M',
            'description' => 'perro marron con collar rojo',
        ]);
        $pet->addMedia(UploadedFile::fake()->image('foto.jpg', 800, 800))
            ->toMediaCollection('photos');
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
            'lost_at' => '2026-05-01',
        ]);

        return $pet->refresh();
    }

    private function fakeJpegBase64(): string
    {
        $image = imagecreatetruecolor(1024, 1024);
        $bg = imagecolorallocate($image, 40, 120, 200);
        imagefilledrectangle($image, 0, 0, 1024, 1024, $bg);
        ob_start();
        imagejpeg($image, null, 90);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return base64_encode($bytes);
    }

    public function test_it_generates_an_ai_poster_and_records_usage(): void
    {
        $base64 = $this->fakeJpegBase64();
        AiImage::fake(fn () => $base64);

        $owner = User::factory()->create();
        $pet = $this->lostPetWithPhoto($owner);
        $uuid = 'ai-job-uuid-1';

        $this->runJob($pet, $uuid, $owner->id);

        $poster = PosterImage::where('submission_uuid', $uuid)->firstOrFail();
        $this->assertSame(PosterTemplate::Lost, $poster->template);
        $this->assertSame('ai', $poster->payload['engine']);
        $this->assertSame('v4', $poster->payload['ai_prompt_version']);
        $this->assertTrue(Storage::disk('public')->exists($poster->square_path));
        $this->assertTrue(Storage::disk('public')->exists($poster->vertical_path));

        $posters = $pet->fresh()->getMedia('posters');
        $this->assertCount(1, $posters);
        $this->assertSame($poster->id, $posters->first()->getCustomProperty('poster_image_id'));
        $this->assertNotNull($posters->first()->getCustomProperty('story_url'));
        $this->assertCount(1, $pet->fresh()->getMedia('poster_stories'));

        $this->assertDatabaseHas('ai_usages', ['context' => 'poster_image']);
        Event::assertDispatched(PosterGenerated::class);
    }

    public function test_prompt_includes_distinctive_features_from_description_and_tags(): void
    {
        $prompts = [];
        $base64 = $this->fakeJpegBase64();
        AiImage::fake(function ($prompt) use (&$prompts, $base64) {
            $prompts[] = $prompt->prompt;

            return $base64;
        });

        $owner = User::factory()->create();
        $pet = Pet::factory()->create([
            'name' => 'Toby',
            'gender' => 'M',
            'description' => 'mancha blanca en el pecho y collar rojo',
        ]);
        $pet->addMedia(UploadedFile::fake()->image('foto.jpg', 800, 800))->toMediaCollection('photos');
        $pet->attachTags(['Caniche', 'Marrón']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner->id,
        ]);

        $this->runJob($pet->refresh(), 'feat-uuid', $owner->id);

        $joined = implode("\n", $prompts);
        $this->assertStringContainsString('Señas particulares', $joined);
        $this->assertStringContainsString('collar rojo', $joined);
        $this->assertStringContainsString('Características', $joined);
        $this->assertStringContainsString('Caniche', $joined);
    }

    public function test_it_falls_back_to_the_classic_poster_when_ai_render_throws(): void
    {
        $throwing = \Mockery::mock(GenerateAiPoster::class);
        $throwing->shouldReceive('execute')->andThrow(new \RuntimeException('image provider down'));
        $this->instance(GenerateAiPoster::class, $throwing);

        $owner = User::factory()->create();
        $pet = $this->lostPetWithPhoto($owner);
        $uuid = 'ai-job-uuid-2';

        $this->runJob($pet, $uuid, $owner->id);

        $poster = PosterImage::where('submission_uuid', $uuid)->firstOrFail();
        $this->assertArrayNotHasKey('engine', $poster->payload);
        $this->assertTrue(Storage::disk('public')->exists($poster->square_path));

        // Classic fallback posters are not added to the gallery.
        $this->assertCount(0, $pet->fresh()->getMedia('posters'));

        Event::assertDispatched(PosterGenerated::class);
    }

    public function test_it_skips_pets_without_a_post(): void
    {
        AiImage::fake(fn () => $this->fakeJpegBase64());

        $pet = Pet::factory()->create();

        $this->runJob($pet, 'ai-job-uuid-3', null);

        $this->assertDatabaseCount('poster_images', 0);
        Event::assertNotDispatched(PosterGenerated::class);
    }

    private function runJob(Pet $pet, string $uuid, ?int $userId): void
    {
        $job = new GenerateAiPosterForPetJob($pet, $uuid, $userId);
        app()->call([$job, 'handle']);
    }
}
