<?php

namespace Tests\Feature\Posts;

use App\Actions\ActivateLostPostOnPublish;
use App\Events\LostPostActivated;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Lost posts go live when processed, for two weeks, and nothing is charged.
 */
#[CoversClass(ActivateLostPostOnPublish::class)]
class LostPostActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function freshPost(array $attributes = []): LostPet
    {
        $pet = Pet::factory()->create();

        return LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'published_at' => null,
            'privacy_level' => 1,
        ], $attributes));
    }

    public function test_a_processed_post_goes_live_for_two_weeks(): void
    {
        $post = $this->freshPost();

        app(ActivateLostPostOnPublish::class)->execute($post);

        $post->refresh();
        $this->assertNotNull($post->published_at);
        $this->assertTrue($post->isLive());
        $this->assertSame(14, (int) round(now()->diffInDays($post->expires_at, false)));
    }

    public function test_activation_keeps_the_privacy_the_family_chose(): void
    {
        $post = $this->freshPost(['privacy_level' => 1]);

        app(ActivateLostPostOnPublish::class)->execute($post);

        $this->assertSame(1, (int) $post->fresh()->privacy_level);
    }

    public function test_activation_announces_the_post(): void
    {
        Event::fake([LostPostActivated::class]);
        $post = $this->freshPost();

        app(ActivateLostPostOnPublish::class)->execute($post);

        Event::assertDispatched(LostPostActivated::class, fn (LostPostActivated $event): bool => $event->post->is($post));
    }

    public function test_reprocessing_never_activates_a_post_twice(): void
    {
        Event::fake([LostPostActivated::class]);
        $post = $this->freshPost();
        $action = app(ActivateLostPostOnPublish::class);

        $action->execute($post);
        $expiresAt = $post->fresh()->expires_at;
        $this->travel(3)->days();
        $action->execute($post->fresh());

        Event::assertDispatchedTimes(LostPostActivated::class, 1);
        $this->assertTrue($expiresAt->equalTo($post->fresh()->expires_at));
    }

    public function test_a_post_already_published_is_left_alone(): void
    {
        Event::fake([LostPostActivated::class]);
        $publishedAt = now()->subDays(5)->startOfSecond();
        $post = $this->freshPost(['published_at' => $publishedAt, 'expires_at' => now()->addDays(2)]);

        app(ActivateLostPostOnPublish::class)->execute($post);

        Event::assertNotDispatched(LostPostActivated::class);
        $this->assertTrue($publishedAt->equalTo($post->fresh()->published_at));
    }
}
