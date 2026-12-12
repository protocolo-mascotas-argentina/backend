<?php

namespace Tests\Feature\External;

use App\Actions\GenerateThumbnail;
use App\Actions\GenerateXSmallThumbnail;
use App\Actions\GeoCodeLocation;
use App\Models\ExternalPost;
use App\Models\LostPet;
use App\Models\User;
use App\Services\External\ProcessExternalPost;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Source;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ProcessExternalPost::class)]
class ProcessExternalPostTest extends TestCase
{
    use RefreshDatabase;

    private User $bot;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        Storage::fake('public');

        $this->bot = User::factory()->create();
        config()->set('biz.external_import.bot_user_id', $this->bot->id);

        $this->mock(GeoCodeLocation::class, fn ($m) => $m->shouldReceive('execute')->andReturn([]));
        $this->mock(GenerateThumbnail::class, fn ($m) => $m->shouldReceive('execute')->andReturnTrue());
        $this->mock(GenerateXSmallThumbnail::class, fn ($m) => $m->shouldReceive('execute')->andReturnTrue());
    }

    public function test_it_creates_an_instagram_flagged_lost_post_owned_by_the_bot(): void
    {
        $post = ExternalPost::factory()->create([
            'event_id' => '20260601-IG-abcdefghijklmnopqrst',
            'original_url' => 'https://www.instagram.com/p/Z9/',
            'handle' => 'refugio',
        ]);

        $classification = [
            'is_pet_post' => true,
            'post_type' => 'LOST',
            'species' => 'DOG',
            'gender' => 'MALE',
            'pet_name' => 'Rocky',
            'breed' => 'Mestizo',
            'size' => 'LARGE',
            'colors' => ['marrón'],
            'location_state' => 'Córdoba',
            'location_city' => 'Córdoba',
            'location_zone' => '',
            'event_date' => '2026-05-30',
            'description' => 'Perro perdido en Córdoba',
        ];

        $model = app(ProcessExternalPost::class)->execute($post, $classification);

        $this->assertInstanceOf(LostPet::class, $model);
        $this->assertSame(Source::Instagram, $model->source);
        $this->assertSame($this->bot->id, $model->user_id);
        $this->assertSame(Species::DOG->value, $model->species);

        $pet = $model->petable;
        $this->assertNotNull($pet);
        $this->assertSame(Source::Instagram, $pet->source);

        $post->refresh();
        $this->assertSame($pet->id, $post->pet_id);
        $this->assertSame(LostPet::class, $post->postable_type);
        $this->assertSame($model->id, $post->postable_id);
        $this->assertSame(FormType::LOST_DOG->value, $post->detected_type);

        $this->assertDatabaseHas('form_submissions', [
            'type' => FormType::LOST_DOG->value,
            'event_id' => $post->event_id,
            'user_id' => $this->bot->id,
        ]);
    }

    public function test_it_skips_non_pet_classification(): void
    {
        $post = ExternalPost::factory()->create([
            'event_id' => '20260601-IG-zzzzzzzzzzzzzzzzzzzz',
        ]);

        $model = app(ProcessExternalPost::class)->execute($post, [
            'is_pet_post' => false,
            'post_type' => 'UNKNOWN',
            'species' => 'UNKNOWN',
        ]);

        $this->assertNull($model);
        $this->assertSame(0, LostPet::count());
    }

    public function test_it_throws_without_configured_bot_user(): void
    {
        config()->set('biz.external_import.bot_user_id', null);

        $post = ExternalPost::factory()->create([
            'event_id' => '20260601-IG-uuuuuuuuuuuuuuuuuuuu',
        ]);

        $this->expectException(\RuntimeException::class);

        app(ProcessExternalPost::class)->execute($post, [
            'is_pet_post' => true,
            'post_type' => 'LOST',
            'species' => 'DOG',
            'gender' => 'MALE',
            'size' => 'MEDIUM',
            'colors' => [],
            'description' => 'x',
            'pet_name' => 'x',
            'breed' => '',
            'location_state' => '',
            'location_city' => '',
            'location_zone' => '',
            'event_date' => '2026-05-30',
        ]);
    }
}
