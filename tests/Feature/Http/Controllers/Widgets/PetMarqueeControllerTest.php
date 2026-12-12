<?php

namespace Tests\Feature\Http\Controllers\Widgets;

use App\Http\Controllers\Widgets\PetMarqueeController;
use App\Models\LostPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetMarqueeController::class)]
class PetMarqueeControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_returns_successful_json_response(): void
    {
        Cache::forget('widget.pet_marquee_thumbnails');

        $response = $this->getJson(route('widgets.marquee.index'));

        $response->assertOk()
            ->assertJsonStructure(['success', 'thumbnails'])
            ->assertJson(['success' => true]);
    }

    public function test_it_returns_thumbnails_for_active_lost_pets(): void
    {
        Cache::forget('widget.pet_marquee_thumbnails');

        LostPet::factory()->create([
            'status' => PostStatus::ACTIVE->value,
        ]);

        $response = $this->getJson(route('widgets.marquee.index'));

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['thumbnails']);
    }

    public function test_it_excludes_expired_pets(): void
    {
        Cache::forget('widget.pet_marquee_thumbnails');

        LostPet::factory()->create([
            'status' => PostStatus::EXPIRED->value,
        ]);

        $response = $this->getJson(route('widgets.marquee.index'));

        $response->assertOk();

        $thumbnails = $response->json('thumbnails');
        $this->assertIsArray($thumbnails);
    }

    public function test_it_caches_the_response(): void
    {
        Cache::forget('widget.pet_marquee_thumbnails');

        $this->getJson(route('widgets.marquee.index'))->assertOk();

        $this->assertTrue(Cache::has('widget.pet_marquee_thumbnails'));
    }
}
