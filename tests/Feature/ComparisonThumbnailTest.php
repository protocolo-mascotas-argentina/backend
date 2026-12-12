<?php

namespace Tests\Feature;

use App\Actions\GenerateComparisonThumbnail;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Services\Comparison\ComparisonThumbnail;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Colors\Rgb\Channels\Blue;
use Intervention\Image\Colors\Rgb\Channels\Green;
use Intervention\Image\Colors\Rgb\Channels\Red;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\MediaLibrary\Support\FileNamer\DefaultFileNamer;
use Tests\TestCase;

#[CoversClass(GenerateComparisonThumbnail::class)]
#[CoversClass(ComparisonThumbnail::class)]
class ComparisonThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_composite_is_square_so_every_preview_crops_it_the_same(): void
    {
        $image = app(GenerateComparisonThumbnail::class)->execute($this->comparison());

        $this->assertSame(1080, $image->width());
        $this->assertSame(1080, $image->height());
    }

    public function test_a_post_without_a_pet_still_renders_its_side(): void
    {
        $comparison = $this->comparison();
        $comparison->lostPet->update(['petable_id' => null, 'petable_type' => null]);

        $image = app(GenerateComparisonThumbnail::class)->execute($comparison->fresh()->load('lostPet', 'foundPet'));

        $this->assertSame(1080, $image->width());
    }

    public function test_the_service_caches_the_composite_on_the_public_disk(): void
    {
        Storage::fake('public');

        $comparison = $this->comparison();
        $service = app(ComparisonThumbnail::class);

        $url = $service->url($comparison);
        $path = $service->path($comparison);

        Storage::disk('public')->assertExists($path);
        $this->assertSame(asset('storage/'.$path), $url);
        $this->assertStringContainsString("comparisons/{$comparison->id}-", $path);
        $this->assertStringEndsWith('.jpg', $path);
    }

    public function test_a_cached_composite_is_reused_until_the_comparison_changes(): void
    {
        Storage::fake('public');

        $comparison = $this->comparison();
        $service = app(ComparisonThumbnail::class);
        $path = $service->path($comparison);

        $service->url($comparison);
        Storage::disk('public')->put($path, 'cached');

        $service->url($comparison);
        $this->assertSame('cached', Storage::disk('public')->get($path));

        $this->travel(2)->seconds();
        $comparison->update(['match' => 95]);

        $fresh = $service->url($comparison);

        $this->assertNotSame($path, $service->path($comparison));
        $this->assertStringContainsString($service->path($comparison), (string) $fresh);
        Storage::disk('public')->assertExists($service->path($comparison));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_the_report_page_shares_the_composite_as_its_preview_image(): void
    {
        Storage::fake('public');

        $comparison = $this->comparison();

        $response = $this->get(route('pet.matches.show', $comparison));

        $response->assertOk()
            ->assertSee('Compartir esta comparativa')
            ->assertSee('storage/'.app(ComparisonThumbnail::class)->path($comparison), false)
            ->assertSee('og:image', false)
            ->assertSee('wa.me', false);
    }

    public function test_the_case_page_previews_the_comparison_for_the_families(): void
    {
        Storage::fake('public');

        $comparison = $this->comparison();
        $matchCase = MatchCase::create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
            'state' => MatchCaseState::Pending->value,
            'match_percent' => $comparison->match,
            'whitelisted_at' => now(),
        ]);

        $participant = MatchCaseParticipant::factory()->create([
            'match_case_id' => $matchCase->id,
            'role' => MatchCaseRole::Lost,
            'user_id' => null,
            'contact_id' => $comparison->lostPet->contact_id,
        ]);

        $response = $this->get(route('match-cases.show-token', [$matchCase, $participant->token]));

        $response->assertOk()
            ->assertSee('storage/'.app(ComparisonThumbnail::class)->path($comparison), false);
    }

    public function test_a_photo_whose_filename_carries_an_accent_still_reaches_the_composite(): void
    {
        Storage::fake('public');

        // Photos attached before AsciiFileNamer kept the accent people typed,
        // and they are still on disk.
        config(['media-library.file_namer' => DefaultFileNamer::class]);

        $comparison = $this->comparison();
        $this->attachPhoto($comparison->lostPet->petable, 'Ñoño en la plaza.jpg', '#ff00ff');

        $image = app(GenerateComparisonThumbnail::class)->execute($comparison->fresh()->load('lostPet.petable', 'foundPet.petable'));

        $panel = $image->colorAt(120, 300);

        $this->assertGreaterThan(200, $panel->channel(Red::class)->value());
        $this->assertLessThan(40, $panel->channel(Green::class)->value());
        $this->assertGreaterThan(200, $panel->channel(Blue::class)->value());
    }

    /**
     * A solid-colour JPEG on the pet, named the way a family names a photo on
     * their phone, so the panel can be told apart from the "Sin foto" fallback.
     */
    private function attachPhoto(Pet $pet, string $fileName, string $hexColor): void
    {
        $source = storage_path('framework/testing/'.$fileName);

        @mkdir(dirname($source), 0777, true);

        file_put_contents(
            $source,
            (string) Image::createImage(600, 600)->fill($hexColor)->encode(new JpegEncoder(quality: 100))
        );

        $media = $pet->addMedia($source)->toMediaCollection('photos');

        $this->assertSame(1, preg_match('/[^ -~]/', $media->getPath()));
    }

    private function comparison(): PetComparison
    {
        $defaults = ['species' => Species::DOG->value];

        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create($defaults),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create($defaults),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }
}
