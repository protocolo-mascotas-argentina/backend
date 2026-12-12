<?php

namespace Tests\Feature;

use App\Actions\GenerateInstagramStory;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Intervention\Image\Encoders\PngEncoder;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GenerateInstagramStory::class)]
class GenerateInstagramStoryTest extends TestCase
{
    use RefreshDatabase;

    protected GenerateInstagramStory $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new GenerateInstagramStory;
    }

    public function test_generates_image_for_lost_pet(): void
    {
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $image = $this->action->execute($pet);

        $this->assertNotNull($image);
        $this->assertEquals(1080, $image->width());
        $this->assertEquals(1920, $image->height());
    }

    public function test_generates_image_for_found_pet(): void
    {
        $foundPet = FoundPet::factory()->create();
        $pet = $foundPet->petable;

        $image = $this->action->execute($pet);

        $this->assertNotNull($image);
        $this->assertEquals(1080, $image->width());
        $this->assertEquals(1920, $image->height());
    }

    public function test_generates_image_for_seen_pet(): void
    {
        $seenPet = SeenPet::factory()->create();
        $pet = $seenPet->petable;

        $image = $this->action->execute($pet);

        $this->assertNotNull($image);
        $this->assertEquals(1080, $image->width());
        $this->assertEquals(1920, $image->height());
    }

    public function test_throws_exception_for_pet_without_post(): void
    {
        $pet = Pet::factory()->create();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Pet must have an associated post');

        $this->action->execute($pet);
    }

    public function test_encodes_to_png_successfully(): void
    {
        $lostPet = LostPet::factory()->create();
        $pet = $lostPet->petable;

        $image = $this->action->execute($pet);
        $encoded = $image->encode(new PngEncoder);

        $this->assertNotEmpty((string) $encoded);
        $this->assertStringStartsWith("\x89PNG", (string) $encoded);
    }
}
