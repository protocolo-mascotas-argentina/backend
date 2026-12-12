<?php

namespace App\Services\Instagram;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin client for the Instagram Content Publishing API through the Graph API
 * ("API setup with Unified login", Standard Access). It posts only to the
 * configured Instagram account with a non-expiring system user token, so no
 * App Review is needed while that account holds a role on the Meta app.
 */
class InstagramPublisher
{
    /**
     * What the token needs to publish posts and comment on them.
     */
    public const REQUIRED_SCOPES = ['instagram_basic', 'instagram_content_publish', 'instagram_manage_comments'];

    private const POLL_ATTEMPTS = 10;

    private const POLL_DELAY_MS = 3000;

    public function __construct(
        private ?string $accountId = null,
        private ?string $accessToken = null,
    ) {
        $this->accountId ??= config('services.instagram_publishing.account_id');
        $this->accessToken ??= config('services.instagram_publishing.access_token');
    }

    public function isConfigured(): bool
    {
        return $this->isDryRun() || (filled($this->accountId) && filled($this->accessToken));
    }

    /**
     * Test mode: everything runs except the calls to Meta, and publishing
     * answers with a made-up media id. For trying the flow locally.
     */
    public function isDryRun(): bool
    {
        return (bool) config('services.instagram_publishing.dry_run');
    }

    /**
     * @return array{id?: string, username?: string, name?: string}
     */
    public function account(): array
    {
        return $this->get((string) $this->accountId, ['fields' => 'id,username,name']);
    }

    /**
     * @return array{quota_usage?: int, config?: array{quota_total?: int, quota_duration?: int}}
     */
    public function publishingLimit(): array
    {
        $data = $this->get("{$this->accountId}/content_publishing_limit", ['fields' => 'quota_usage,config']);

        return $data['data'][0] ?? [];
    }

    /**
     * The permissions the token was really granted, or null when Meta does
     * not say (the check then only warns).
     *
     * @return list<string>|null
     */
    public function scopes(): ?array
    {
        try {
            $scopes = $this->get('debug_token', ['input_token' => (string) $this->accessToken])['data']['scopes'] ?? null;
        } catch (RuntimeException) {
            return null;
        }

        return is_array($scopes) ? array_values(array_map('strval', $scopes)) : null;
    }

    /**
     * The account's latest posts, newest first.
     *
     * @return list<array{id: string, caption?: string, permalink?: string, timestamp?: string, comments_count?: int}>
     */
    public function recentMedia(int $limit = 5): array
    {
        return $this->get("{$this->accountId}/media", [
            'fields' => 'id,caption,permalink,timestamp,comments_count',
            'limit' => (string) $limit,
        ])['data'] ?? [];
    }

    /**
     * Comment on one of the account's own posts and return the comment id.
     * Captions cannot be edited once published, so this is how a post gets news.
     */
    public function comment(string $mediaId, string $message): string
    {
        if ($this->isDryRun()) {
            logger()->info('Instagram dry run: comment not sent to Meta.', ['media_id' => $mediaId, 'message' => $message]);

            return 'dry-run-comment-'.now()->format('YmdHis');
        }

        $comment = $this->post("{$mediaId}/comments", ['message' => $message]);

        return (string) ($comment['id'] ?? throw new RuntimeException('Instagram did not return a comment id.'));
    }

    /**
     * @return list<array{id: string, text?: string, username?: string, timestamp?: string}>
     */
    public function comments(string $mediaId): array
    {
        return $this->get("{$mediaId}/comments", ['fields' => 'id,text,username,timestamp'])['data'] ?? [];
    }

    public function deleteComment(string $commentId): void
    {
        if ($this->isDryRun()) {
            return;
        }

        $this->decode($this->http()->delete($this->versionedUrl($commentId).'?'.http_build_query(['access_token' => $this->accessToken])));
    }

    /**
     * Publish a single JPEG reachable at a public URL and return the new media id.
     */
    public function publishImage(string $imageUrl, string $caption, ?string $photoTag = null, ?string $collaborator = null): string
    {
        return $this->publish([$imageUrl], $caption, $photoTag, $this->usernames($collaborator), [])->mediaId;
    }

    /**
     * Publish 2 to 10 public JPEGs as one carousel post and return the new media id.
     *
     * @param  array<int, string>  $imageUrls
     */
    public function publishCarousel(array $imageUrls, string $caption, ?string $photoTag = null, ?string $collaborator = null): string
    {
        if (count($imageUrls) < 2 || count($imageUrls) > 10) {
            throw new RuntimeException('An Instagram carousel takes between 2 and 10 images.');
        }

        return $this->publish($imageUrls, $caption, $photoTag, $this->usernames($collaborator), [])->mediaId;
    }

    /**
     * One image, or a carousel when there are several.
     *
     * @param  array<int, string>  $imageUrls
     */
    public function publishImages(array $imageUrls, string $caption, ?string $photoTag = null, ?string $collaborator = null): string
    {
        return $this->publishWithCollaborators($imageUrls, $caption, $photoTag, $this->usernames($collaborator), [])->mediaId;
    }

    /**
     * Publish with collaborators that must go ({@see $required}, the family)
     * and others that may be dropped ({@see $optional}, gatherings): when Meta
     * refuses the post with them, it is sent once more without the optional
     * ones and the result says why they were dropped.
     *
     * @param  array<int, string>  $imageUrls
     * @param  list<string>  $required
     * @param  list<string>  $optional
     */
    public function publishWithCollaborators(array $imageUrls, string $caption, ?string $photoTag, array $required, array $optional): InstagramPublishResult
    {
        if ($this->isDryRun()) {
            logger()->info('Instagram dry run: nothing was sent to Meta.', [
                'images' => $imageUrls,
                'caption' => $caption,
                'photo_tag' => $photoTag,
                'collaborators' => array_merge($required, $optional),
            ]);

            return new InstagramPublishResult('dry-run-'.now()->format('YmdHis'));
        }

        return $this->publish($imageUrls, $caption, $photoTag, $required, $optional);
    }

    /**
     * Who was invited to share a post and whether they answered: username
     * => accepted, pending or declined.
     *
     * @return array<string, string>
     */
    public function collaborators(string $mediaId): array
    {
        if ($this->isDryRun()) {
            return [];
        }

        $invites = [];

        foreach ($this->get("{$mediaId}/collaborators", ['fields' => 'id,username,invite_status'])['data'] ?? [] as $row) {
            if (is_array($row) && isset($row['username'])) {
                $invites[mb_strtolower((string) $row['username'])] = mb_strtolower((string) ($row['invite_status'] ?? 'pending'));
            }
        }

        return $invites;
    }

    /**
     * Whether Instagram knows the account as a business or creator one, the
     * only kind Business Discovery can see. Null when it cannot tell: a
     * personal public account answers the same as a missing one.
     */
    public function accountExists(string $username): ?bool
    {
        if ($this->isDryRun() || ! filled($this->accountId)) {
            return null;
        }

        try {
            $data = $this->get((string) $this->accountId, ['fields' => "business_discovery.username({$username}){username}"]);
        } catch (RuntimeException) {
            return false;
        }

        return isset($data['business_discovery']['username']);
    }

    /**
     * @param  array<int, string>  $imageUrls
     * @param  list<string>  $required
     * @param  list<string>  $optional
     */
    private function publish(array $imageUrls, string $caption, ?string $photoTag, array $required, array $optional): InstagramPublishResult
    {
        $imageUrls = array_values($imageUrls);

        if (count($imageUrls) === 1) {
            $base = ['image_url' => $imageUrls[0], 'caption' => $caption] + $this->photoTagField($photoTag);
        } else {
            if (count($imageUrls) > 10) {
                throw new RuntimeException('An Instagram carousel takes between 2 and 10 images.');
            }

            $children = array_map(
                fn (string $url, int $index): string => $this->createContainer(
                    ['image_url' => $url, 'is_carousel_item' => 'true'] + ($index === 0 ? $this->photoTagField($photoTag) : [])
                ),
                $imageUrls,
                array_keys($imageUrls)
            );

            $base = ['media_type' => 'CAROUSEL', 'children' => implode(',', $children), 'caption' => $caption];
        }

        $dropped = null;

        try {
            $containerId = $this->createContainer($base + $this->collaboratorField(array_merge($required, $optional)));
        } catch (RuntimeException $exception) {
            if ($optional === []) {
                throw $exception;
            }

            $dropped = $exception->getMessage();
            $containerId = $this->createContainer($base + $this->collaboratorField($required));
        }

        return new InstagramPublishResult($this->publishContainer($containerId), $dropped);
    }

    /**
     * @return list<string>
     */
    private function usernames(?string $username): array
    {
        return $username === null || $username === '' ? [] : [$username];
    }

    /**
     * A tag in the middle of the photo, where the animal usually is.
     *
     * @return array<string, string>
     */
    private function photoTagField(?string $username): array
    {
        return $username === null || $username === ''
            ? []
            : ['user_tags' => (string) json_encode([['username' => $username, 'x' => 0.5, 'y' => 0.5]])];
    }

    /**
     * Invitations to share the post (at most three); it shows on their
     * profiles once accepted.
     *
     * @param  list<string>  $usernames
     * @return array<string, string>
     */
    private function collaboratorField(array $usernames): array
    {
        $usernames = array_values(array_unique(array_filter($usernames, fn (string $username): bool => $username !== '')));

        return $usernames === [] ? [] : ['collaborators' => (string) json_encode(array_slice($usernames, 0, 3))];
    }

    /**
     * @param  array<string, string>  $fields
     */
    private function createContainer(array $fields): string
    {
        $containerId = (string) ($this->post("{$this->accountId}/media", $fields)['id'] ?? '');

        if ($containerId === '') {
            throw new RuntimeException('Instagram did not return a media container id.');
        }

        $this->waitUntilFinished($containerId);

        return $containerId;
    }

    private function publishContainer(string $containerId): string
    {
        $published = $this->post("{$this->accountId}/media_publish", ['creation_id' => $containerId]);

        return (string) ($published['id'] ?? throw new RuntimeException('Instagram did not return a media id.'));
    }

    /**
     * The post's public address, for the console and the activity log.
     */
    public function permalink(string $mediaId): ?string
    {
        if ($this->isDryRun()) {
            return null;
        }

        return $this->get($mediaId, ['fields' => 'permalink'])['permalink'] ?? null;
    }

    private function waitUntilFinished(string $containerId): void
    {
        for ($attempt = 1; $attempt <= self::POLL_ATTEMPTS; $attempt++) {
            $status = $this->get($containerId, ['fields' => 'status_code'])['status_code'] ?? null;

            if ($status === 'FINISHED') {
                return;
            }

            if (in_array($status, ['ERROR', 'EXPIRED'], true)) {
                throw new RuntimeException("Instagram media container {$containerId} ended as {$status}.");
            }

            usleep(self::POLL_DELAY_MS * 1000);
        }

        throw new RuntimeException("Instagram media container {$containerId} was not ready in time.");
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = []): array
    {
        return $this->decode($this->http()->get($this->versionedUrl($path), $query + ['access_token' => $this->accessToken]));
    }

    /**
     * @param  array<string, string>  $form
     * @return array<string, mixed>
     */
    private function post(string $path, array $form): array
    {
        return $this->decode($this->http()->asForm()->post($this->versionedUrl($path), $form + ['access_token' => $this->accessToken]));
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $message = $response->json('error.message') ?? $response->body();

            throw new RuntimeException("Instagram API error ({$response->status()}): {$message}");
        }

        return $response->json() ?? [];
    }

    private function http(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Instagram publishing is not configured (INSTAGRAM_PUBLISHING_ACCOUNT_ID / _ACCESS_TOKEN).');
        }

        return Http::timeout(30)->acceptJson();
    }

    private function versionedUrl(string $path): string
    {
        return rtrim((string) config('services.instagram_publishing.graph_url'), '/').'/'.config('services.instagram_publishing.graph_version').'/'.ltrim($path, '/');
    }
}
