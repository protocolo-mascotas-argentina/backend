<?php

namespace Tests\Feature;

use App\Console\Commands\InstagramCommentReunionCommand;
use App\Events\PetReunited;
use App\Jobs\SendInstagramReunionCommentJob;
use App\Listeners\CommentReunionOnInstagram;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Services\Instagram\InstagramCaption;
use App\Services\Instagram\InstagramReunionComments;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(CommentReunionOnInstagram::class)]
#[CoversClass(InstagramReunionComments::class)]
#[CoversClass(SendInstagramReunionCommentJob::class)]
#[CoversClass(InstagramCommentReunionCommand::class)]
#[CoversClass(InstagramCaption::class)]
class InstagramReunionCommentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.instagram_publishing.account_id' => '1784',
            'services.instagram_publishing.access_token' => 'token-abc',
            'services.instagram_publishing.graph_url' => 'https://graph.facebook.com',
            'services.instagram_publishing.graph_version' => 'v24.0',
            'services.instagram_publishing.dry_run' => false,
        ]);
    }

    public function test_listener_is_registered_for_reunions(): void
    {
        Event::fake();

        Event::assertListening(PetReunited::class, CommentReunionOnInstagram::class);
    }

    public function test_reunion_queues_one_comment_per_published_post(): void
    {
        Queue::fake();
        $post = $this->lostPost(PostStatus::REUNITED);
        $published = InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'media_id' => 'media-1']);
        InstagramPost::factory()->pending()->create(['pet_id' => $post->petable_id]);
        InstagramPost::factory()->failed()->create(['pet_id' => $post->petable_id]);
        InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'media_id' => 'dry-run-20261129', 'permalink' => null]);

        $this->reunite($post);

        Queue::assertPushed(SendInstagramReunionCommentJob::class, 1);
        Queue::assertPushed(SendInstagramReunionCommentJob::class, fn (SendInstagramReunionCommentJob $job): bool => $job->instagramPost->is($published));
        $this->assertNotNull($published->fresh()->reunion_comment_queued_at);
    }

    public function test_a_reunion_announced_twice_comments_once(): void
    {
        Queue::fake();
        $post = $this->lostPost(PostStatus::REUNITED);
        InstagramPost::factory()->create(['pet_id' => $post->petable_id]);

        $this->reunite($post);
        $this->reunite($post);

        Queue::assertPushed(SendInstagramReunionCommentJob::class, 1);
    }

    public function test_every_pet_of_the_reunion_counts(): void
    {
        Queue::fake();
        $lost = $this->lostPost(PostStatus::REUNITED);
        $found = FoundPet::factory()->create([
            'petable_id' => Pet::factory()->create()->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::REUNITED->value,
        ]);
        InstagramPost::factory()->create(['pet_id' => $found->petable_id]);

        app(CommentReunionOnInstagram::class)->handle(new PetReunited(ReunitedPet::factory()->create(), posts: [$lost, $found]));

        Queue::assertPushed(SendInstagramReunionCommentJob::class, fn (SendInstagramReunionCommentJob $job): bool => $job->instagramPost->pet_id === $found->petable_id);
    }

    public function test_nothing_is_queued_when_instagram_is_not_configured(): void
    {
        Queue::fake();
        config(['services.instagram_publishing.access_token' => null]);
        $post = $this->lostPost(PostStatus::REUNITED);
        InstagramPost::factory()->create(['pet_id' => $post->petable_id]);

        $this->reunite($post);

        Queue::assertNothingPushed();
    }

    public function test_job_posts_the_comment_and_records_it(): void
    {
        Http::fake(['graph.facebook.com/v24.0/media-1/comments' => Http::response(['id' => 'comment-5'])]);
        $post = $this->lostPost(PostStatus::REUNITED);
        $instagramPost = InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'media_id' => 'media-1', 'reunion_comment_queued_at' => now()]);

        (new SendInstagramReunionCommentJob($instagramPost))->handle(app(InstagramReunionComments::class));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.facebook.com/v24.0/media-1/comments'
            && str_contains($request['message'], 'Toby'));
        $instagramPost->refresh();
        $this->assertSame('comment-5', $instagramPost->reunion_comment_id);
        $this->assertNotNull($instagramPost->reunion_commented_at);
        $this->assertDatabaseHas('activity_log', ['description' => 'Comentó el reencuentro en Instagram', 'subject_id' => $post->petable_id]);
    }

    public function test_a_refused_comment_is_recorded_and_not_retried_by_the_queue(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Media not found']], 400)]);
        $post = $this->lostPost(PostStatus::REUNITED);
        $instagramPost = InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'media_id' => 'media-1']);

        $this->assertFalse(app(InstagramReunionComments::class)->send($instagramPost));

        $instagramPost->refresh();
        $this->assertNull($instagramPost->reunion_comment_id);
        $this->assertStringContainsString('Media not found', (string) $instagramPost->reunion_comment_error);
        $this->assertSame(1, (new SendInstagramReunionCommentJob($instagramPost))->tries);
    }

    public function test_an_already_commented_post_is_not_commented_again(): void
    {
        Http::fake();
        $post = $this->lostPost(PostStatus::REUNITED);
        $instagramPost = InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'reunion_comment_id' => 'comment-1']);

        $this->assertTrue(app(InstagramReunionComments::class)->send($instagramPost));

        Http::assertNothingSent();
    }

    public function test_dry_run_records_a_made_up_comment_without_calling_meta(): void
    {
        config(['services.instagram_publishing.dry_run' => true]);
        Http::fake();
        $post = $this->lostPost(PostStatus::REUNITED);
        $instagramPost = InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'media_id' => 'dry-run-1', 'permalink' => null]);

        $this->assertTrue(app(InstagramReunionComments::class)->send($instagramPost));

        Http::assertNothingSent();
        $this->assertStringStartsWith('dry-run-comment-', (string) $instagramPost->fresh()->reunion_comment_id);
    }

    public function test_comment_wording_uses_the_name_or_the_animal(): void
    {
        $caption = app(InstagramCaption::class);

        $named = $this->pet(['name' => 'Toby']);
        $this->assertStringContainsString('Toby', $caption->reunionComment($named));

        $nameless = $this->pet(['name' => '', 'gender' => 'F', 'species' => Species::CAT->value]);
        $comment = $caption->reunionComment($nameless);
        $this->assertMatchesRegularExpression('/(Esta gata|esta gata)/', $comment);
        $this->assertStringContainsString('Gracias', $comment);
        $this->assertStringNotContainsString('misionmascota.org/', $comment);
    }

    public function test_comment_wording_varies_between_cases(): void
    {
        $caption = app(InstagramCaption::class);

        $comments = collect(range(1, 3))->map(fn (): string => $caption->reunionComment($this->pet(['name' => 'Toby'])))->unique();

        $this->assertCount(3, $comments);
    }

    public function test_command_retries_a_failed_comment(): void
    {
        Http::fake(['graph.facebook.com/v24.0/media-1/comments' => Http::response(['id' => 'comment-9'])]);
        $post = $this->lostPost(PostStatus::REUNITED);
        $instagramPost = InstagramPost::factory()->create([
            'pet_id' => $post->petable_id,
            'media_id' => 'media-1',
            'reunion_comment_queued_at' => now(),
            'reunion_comment_error' => 'Instagram API error (500): boom',
        ]);

        $this->artisan('app:instagram-comment-reunion', ['reference' => $post->petable->reference()])
            ->expectsOutputToContain('comment id comment-9')
            ->assertSuccessful();

        $this->assertNull($instagramPost->fresh()->reunion_comment_error);
    }

    public function test_command_needs_force_for_a_case_not_reunited(): void
    {
        Http::fake();
        $post = $this->lostPost(PostStatus::ACTIVE);
        InstagramPost::factory()->create(['pet_id' => $post->petable_id]);

        $this->artisan('app:instagram-comment-reunion', ['reference' => $post->petable->reference()])
            ->expectsOutputToContain('--force')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_command_reports_when_there_is_nothing_to_comment(): void
    {
        $post = $this->lostPost(PostStatus::REUNITED);

        $this->artisan('app:instagram-comment-reunion', ['reference' => $post->petable->reference()])
            ->expectsOutputToContain('Nothing to comment')
            ->assertSuccessful();
    }

    public function test_command_rejects_an_unknown_reference(): void
    {
        $this->artisan('app:instagram-comment-reunion', ['reference' => 'MMN 999999'])
            ->expectsOutputToContain('No case with that reference.')
            ->assertFailed();
    }

    public function test_admin_history_shows_the_reunion_comment(): void
    {
        $post = $this->lostPost(PostStatus::REUNITED);
        InstagramPost::factory()->create(['pet_id' => $post->petable_id, 'reunion_comment_id' => 'comment-1', 'reunion_commented_at' => now()]);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('system');
        $admin->givePermissionTo('system');

        $this->actingAs($admin)
            ->get(route('admin.instagram.index'))
            ->assertOk()
            ->assertSee('Reencuentro comentado el '.now()->format('d/m/Y'));
    }

    private function reunite(LostPet $post): void
    {
        app(CommentReunionOnInstagram::class)->handle(new PetReunited(ReunitedPet::factory()->create(), $post->petable, null, [$post]));
    }

    private function lostPost(PostStatus $status): LostPet
    {
        $post = LostPet::factory()->create([
            'petable_id' => $this->pet(['name' => 'Toby'])->id,
            'petable_type' => Pet::class,
            'status' => $status->value,
        ]);

        return $post->load('petable');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pet(array $attributes): Pet
    {
        return Pet::factory()->create($attributes + ['species' => Species::DOG->value, 'gender' => 'M', 'description' => '']);
    }
}
