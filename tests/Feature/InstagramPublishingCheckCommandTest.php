<?php

namespace Tests\Feature;

use App\Console\Commands\InstagramPublishingCheckCommand;
use App\Services\Instagram\InstagramPublisher;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(InstagramPublishingCheckCommand::class)]
#[CoversClass(InstagramPublisher::class)]
class InstagramPublishingCheckCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.instagram_publishing.account_id' => '1784',
            'services.instagram_publishing.access_token' => 'token-abc',
            'services.instagram_publishing.graph_url' => 'https://graph.facebook.com',
            'services.instagram_publishing.graph_version' => 'v24.0',
        ]);
    }

    public function test_fails_when_not_configured(): void
    {
        config(['services.instagram_publishing.access_token' => null]);
        Http::fake();

        $this->artisan('app:instagram-publishing-check')
            ->expectsOutputToContain('INSTAGRAM_PUBLISHING_ACCOUNT_ID')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_reports_account_and_quota(): void
    {
        Http::fake($this->accountResponses());

        $this->artisan('app:instagram-publishing-check')
            ->expectsOutputToContain('Connected as @misionmascota (id 1784)')
            ->doesntExpectOutputToContain('Missing scopes')
            ->expectsOutputToContain('Posts used in the last 24 h: 3 / 100')
            ->assertSuccessful();
    }

    public function test_reports_api_errors_without_crashing(): void
    {
        Http::fake([
            'graph.facebook.com/v24.0/1784?*' => Http::response(['error' => ['message' => 'Invalid OAuth access token']], 400),
        ]);

        $this->artisan('app:instagram-publishing-check')
            ->expectsOutputToContain('Invalid OAuth access token')
            ->assertFailed();
    }

    public function test_publishes_a_test_image_after_confirmation(): void
    {
        Http::fake($this->accountResponses() + [
            'graph.facebook.com/v24.0/1784/media_publish' => Http::response(['id' => 'media-99']),
            'graph.facebook.com/v24.0/1784/media' => Http::response(['id' => 'container-7']),
            'graph.facebook.com/v24.0/container-7*' => Http::response(['status_code' => 'FINISHED']),
        ]);

        $this->artisan('app:instagram-publishing-check', ['--publish' => 'https://example.com/a.jpg', '--caption' => 'Hola'])
            ->expectsConfirmation('Publish https://example.com/a.jpg to @misionmascota for real?', 'yes')
            ->expectsOutputToContain('Published, media id media-99')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.facebook.com/v24.0/1784/media'
            && $request['image_url'] === 'https://example.com/a.jpg'
            && $request['caption'] === 'Hola');
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/media_publish')
            && $request['creation_id'] === 'container-7');
    }

    public function test_does_not_publish_when_declined(): void
    {
        Http::fake($this->accountResponses());

        $this->artisan('app:instagram-publishing-check', ['--publish' => 'https://example.com/a.jpg'])
            ->expectsConfirmation('Publish https://example.com/a.jpg to @misionmascota for real?', 'no')
            ->expectsOutputToContain('Skipped publishing.')
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/media'));
    }

    public function test_fails_when_container_errors(): void
    {
        Http::fake($this->accountResponses() + [
            'graph.facebook.com/v24.0/1784/media' => Http::response(['id' => 'container-7']),
            'graph.facebook.com/v24.0/container-7*' => Http::response(['status_code' => 'ERROR']),
        ]);

        $this->artisan('app:instagram-publishing-check', ['--publish' => 'https://example.com/a.jpg'])
            ->expectsConfirmation('Publish https://example.com/a.jpg to @misionmascota for real?', 'yes')
            ->expectsOutputToContain('ended as ERROR')
            ->assertFailed();

        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/media_publish'));
    }

    public function test_reports_token_scopes_and_what_is_missing(): void
    {
        Http::fake([
            'graph.facebook.com/v24.0/debug_token*' => Http::response(['data' => ['scopes' => ['instagram_basic', 'instagram_content_publish', 'ads_read']]]),
        ] + $this->accountResponses());

        $this->artisan('app:instagram-publishing-check')
            ->expectsOutputToContain('Token scopes: instagram_basic, instagram_content_publish, ads_read')
            ->expectsOutputToContain('Missing scopes: instagram_manage_comments')
            ->expectsOutputToContain('Not needed by the publisher: ads_read')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/debug_token')
            && $request['input_token'] === 'token-abc');
    }

    public function test_unreadable_scopes_only_warn(): void
    {
        Http::fake([
            'graph.facebook.com/v24.0/debug_token*' => Http::response(['error' => ['message' => 'nope']], 400),
        ] + $this->accountResponses());

        $this->artisan('app:instagram-publishing-check')
            ->expectsOutputToContain('Could not read the token scopes from Meta.')
            ->assertSuccessful();
    }

    public function test_lists_recent_posts(): void
    {
        Http::fake($this->accountResponses() + [
            'graph.facebook.com/v24.0/1784/media*' => Http::response(['data' => [
                ['id' => 'media-1', 'caption' => 'Buscamos a Toby', 'permalink' => 'https://www.instagram.com/p/abc/', 'timestamp' => '2026-11-29T10:00:00+0000', 'comments_count' => 2],
            ]]),
        ]);

        $this->artisan('app:instagram-publishing-check', ['--recent' => true])
            ->expectsOutputToContain('media-1')
            ->assertSuccessful();
    }

    public function test_comments_on_a_post_checks_it_shows_and_deletes_it(): void
    {
        Http::fake($this->accountResponses() + [
            'graph.facebook.com/v24.0/media-1/comments?*' => Http::response(['data' => [['id' => 'comment-5', 'text' => 'Hola']]]),
            'graph.facebook.com/v24.0/media-1/comments' => Http::response(['id' => 'comment-5']),
            'graph.facebook.com/v24.0/comment-5*' => Http::response(['success' => true]),
        ]);

        $this->artisan('app:instagram-publishing-check', ['--comment' => 'media-1', '--message' => 'Hola'])
            ->expectsConfirmation('Comment "Hola" on media media-1 for real?', 'yes')
            ->expectsOutputToContain('Commented, comment id comment-5')
            ->expectsOutputToContain('The comment shows on the post.')
            ->expectsConfirmation('Delete the test comment now?', 'yes')
            ->expectsOutputToContain('Deleted the test comment.')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://graph.facebook.com/v24.0/media-1/comments'
            && $request['message'] === 'Hola');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
            && str_starts_with($request->url(), 'https://graph.facebook.com/v24.0/comment-5?'));
    }

    public function test_keeps_the_comment_when_not_deleting(): void
    {
        Http::fake($this->accountResponses() + [
            'graph.facebook.com/v24.0/media-1/comments?*' => Http::response(['data' => []]),
            'graph.facebook.com/v24.0/media-1/comments' => Http::response(['id' => 'comment-5']),
        ]);

        $this->artisan('app:instagram-publishing-check', ['--comment' => 'media-1'])
            ->expectsConfirmation('Comment "Comentario de prueba de Misión Mascota" on media media-1 for real?', 'yes')
            ->expectsOutputToContain('The comment does not show on the post yet.')
            ->expectsConfirmation('Delete the test comment now?', 'no')
            ->expectsOutputToContain('--delete-comment=comment-5')
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'DELETE');
    }

    public function test_does_not_comment_when_declined(): void
    {
        Http::fake($this->accountResponses());

        $this->artisan('app:instagram-publishing-check', ['--comment' => 'media-1'])
            ->expectsConfirmation('Comment "Comentario de prueba de Misión Mascota" on media media-1 for real?', 'no')
            ->expectsOutputToContain('Skipped commenting.')
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/comments'));
    }

    public function test_deletes_a_comment_by_id(): void
    {
        Http::fake($this->accountResponses() + [
            'graph.facebook.com/v24.0/comment-5*' => Http::response(['success' => true]),
        ]);

        $this->artisan('app:instagram-publishing-check', ['--delete-comment' => 'comment-5'])
            ->expectsConfirmation('Delete comment comment-5?', 'yes')
            ->expectsOutputToContain('Deleted the comment.')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE');
    }

    public function test_dry_run_comment_sends_nothing(): void
    {
        config(['services.instagram_publishing.dry_run' => true]);
        Http::fake();

        $this->assertStringStartsWith('dry-run-comment-', app(InstagramPublisher::class)->comment('media-1', 'Hola'));

        Http::assertNothingSent();
    }

    /**
     * @return array<string, PromiseInterface>
     */
    private function accountResponses(): array
    {
        return [
            'graph.facebook.com/v24.0/1784?*' => Http::response(['id' => '1784', 'username' => 'misionmascota', 'name' => 'Misión Mascota']),
            'graph.facebook.com/v24.0/debug_token*' => Http::response(['data' => ['scopes' => InstagramPublisher::REQUIRED_SCOPES]]),
            'graph.facebook.com/v24.0/1784/content_publishing_limit*' => Http::response(['data' => [['quota_usage' => 3, 'config' => ['quota_total' => 100, 'quota_duration' => 86400]]]]),
        ];
    }
}
