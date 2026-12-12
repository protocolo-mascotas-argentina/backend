<?php

namespace Tests\Feature;

use App\Actions\RefinePosterDescription;
use App\Enums\PosterTemplate;
use App\Events\PosterGenerated;
use App\Jobs\GeneratePosterForPetJob;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PosterImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GeneratePosterForPetJob::class)]
class GeneratePosterForPetJobTest extends TestCase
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

    public function test_it_generates_a_poster_using_the_refined_description(): void
    {
        $this->instance(RefinePosterDescription::class, $this->fakeRefiner([
            'improved_description' => 'Perro marrón con collar rojo, castrado.',
            'score' => 8,
            'feedback' => ['Listo.'],
            'ai_used' => true,
        ]));

        $owner = User::factory()->create();
        $pet = $this->lostPetWithPhoto($owner);
        $uuid = 'job-uuid-1';

        $this->runJob($pet, $uuid, $owner->id);

        $poster = PosterImage::where('submission_uuid', $uuid)->firstOrFail();
        $this->assertSame(PosterTemplate::Lost, $poster->template);
        $this->assertSame('Perro marrón con collar rojo, castrado.', $poster->payload['description']);
        $this->assertEquals(8, $poster->payload['ai_score']);
        $this->assertTrue(Storage::disk('public')->exists($poster->square_path));
        $this->assertTrue(Storage::disk('public')->exists($poster->vertical_path));

        Event::assertDispatched(PosterGenerated::class);
    }

    public function test_it_falls_back_to_the_raw_description_when_ai_fails(): void
    {
        $throwing = \Mockery::mock(RefinePosterDescription::class);
        $throwing->shouldReceive('execute')->andThrow(new \RuntimeException('AI down'));
        $this->instance(RefinePosterDescription::class, $throwing);

        $owner = User::factory()->create();
        $pet = $this->lostPetWithPhoto($owner);
        $uuid = 'job-uuid-2';

        $this->runJob($pet, $uuid, $owner->id);

        $poster = PosterImage::where('submission_uuid', $uuid)->firstOrFail();
        $this->assertSame('perro marron con collar rojo', $poster->payload['description']);
        $this->assertTrue(Storage::disk('public')->exists($poster->square_path));

        Event::assertDispatched(PosterGenerated::class);
    }

    public function test_it_skips_pets_without_a_post(): void
    {
        $this->instance(RefinePosterDescription::class, $this->fakeRefiner([
            'improved_description' => 'x',
            'score' => 0,
            'feedback' => [],
            'ai_used' => false,
        ]));

        $pet = Pet::factory()->create();

        $this->runJob($pet, 'job-uuid-3', null);

        $this->assertDatabaseCount('poster_images', 0);
        Event::assertNotDispatched(PosterGenerated::class);
    }

    private function runJob(Pet $pet, string $uuid, ?int $userId): void
    {
        $job = new GeneratePosterForPetJob($pet, $uuid, $userId);
        app()->call([$job, 'handle']);
    }

    /**
     * @param  array{improved_description: string, score: int, feedback: array<int, string>, ai_used: bool}  $result
     */
    private function fakeRefiner(array $result): RefinePosterDescription
    {
        $mock = \Mockery::mock(RefinePosterDescription::class);
        $mock->shouldReceive('execute')->andReturn($result);

        return $mock;
    }
}
