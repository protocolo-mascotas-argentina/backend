<?php

namespace App\Console\Commands;

use App\Services\Instagram\InstagramPublisher;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

class InstagramPublishingCheckCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:instagram-publishing-check
                            {--publish= : Public JPEG URL to publish as a real test post}
                            {--caption=Prueba de publicación de Misión Mascota : Caption for the test post}
                            {--recent : List the latest posts with their media ids}
                            {--comment= : Media id of one of our posts to leave a test comment on}
                            {--message=Comentario de prueba de Misión Mascota : Text of the test comment}
                            {--delete-comment= : Comment id to delete}';

    /**
     * @var string
     */
    protected $description = 'Check the Instagram publishing token, scopes and quota; optionally publish a test post or comment';

    public function handle(InstagramPublisher $publisher): int
    {
        if (! $publisher->isConfigured()) {
            $this->error('Set INSTAGRAM_PUBLISHING_ACCOUNT_ID and INSTAGRAM_PUBLISHING_ACCESS_TOKEN first.');

            return self::FAILURE;
        }

        try {
            $account = $publisher->account();
            $this->info("Connected as @{$account['username']} (id {$account['id']})");

            $this->reportScopes($publisher);

            $limit = $publisher->publishingLimit();
            $total = $limit['config']['quota_total'] ?? '?';
            $this->info('Posts used in the last 24 h: '.($limit['quota_usage'] ?? '?')." / {$total}");

            if ($this->option('recent')) {
                $this->listRecent($publisher);
            }

            if ($commentId = $this->option('delete-comment')) {
                $this->deleteComment($publisher, (string) $commentId);
            }

            if ($mediaId = $this->option('comment')) {
                $this->leaveTestComment($publisher, (string) $mediaId, (string) $this->option('message'));
            }

            if ($url = $this->option('publish')) {
                if (! $this->confirm("Publish {$url} to @{$account['username']} for real?", false)) {
                    $this->line('Skipped publishing.');

                    return self::SUCCESS;
                }

                $mediaId = $publisher->publishImage($url, (string) $this->option('caption'));
                $this->info("Published, media id {$mediaId}");
            }
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function reportScopes(InstagramPublisher $publisher): void
    {
        $scopes = $publisher->scopes();

        if ($scopes === null) {
            $this->warn('Could not read the token scopes from Meta.');

            return;
        }

        $this->info('Token scopes: '.implode(', ', $scopes));

        $missing = array_diff(InstagramPublisher::REQUIRED_SCOPES, $scopes);

        if ($missing !== []) {
            $this->warn('Missing scopes: '.implode(', ', $missing));
        }

        $extra = array_diff($scopes, InstagramPublisher::REQUIRED_SCOPES);

        if ($extra !== []) {
            $this->line('Not needed by the publisher: '.implode(', ', $extra));
        }
    }

    private function listRecent(InstagramPublisher $publisher): void
    {
        $this->table(['Media id', 'Date', 'Comments', 'Caption', 'Link'], array_map(fn (array $media): array => [
            $media['id'],
            $media['timestamp'] ?? '',
            $media['comments_count'] ?? '',
            Str::limit(str_replace("\n", ' ', $media['caption'] ?? ''), 40),
            $media['permalink'] ?? '',
        ], $publisher->recentMedia()));
    }

    private function leaveTestComment(InstagramPublisher $publisher, string $mediaId, string $message): void
    {
        if (! $this->confirm("Comment \"{$message}\" on media {$mediaId} for real?", false)) {
            $this->line('Skipped commenting.');

            return;
        }

        $commentId = $publisher->comment($mediaId, $message);
        $this->info("Commented, comment id {$commentId}");

        if ($publisher->isDryRun()) {
            return;
        }

        $visible = collect($publisher->comments($mediaId))->contains('id', $commentId);
        $visible
            ? $this->info('The comment shows on the post.')
            : $this->warn('The comment does not show on the post yet.');

        if ($this->confirm('Delete the test comment now?', false)) {
            $publisher->deleteComment($commentId);
            $this->info('Deleted the test comment.');
        } else {
            $this->line("Delete it later with --delete-comment={$commentId}");
        }
    }

    private function deleteComment(InstagramPublisher $publisher, string $commentId): void
    {
        if (! $this->confirm("Delete comment {$commentId}?", false)) {
            $this->line('Skipped deleting.');

            return;
        }

        $publisher->deleteComment($commentId);
        $this->info('Deleted the comment.');
    }
}
