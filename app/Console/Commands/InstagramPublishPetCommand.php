<?php

namespace App\Console\Commands;

use App\Enums\InstagramPostStatus;
use App\Services\Instagram\InstagramPetPublishing;
use Illuminate\Console\Command;
use RuntimeException;

class InstagramPublishPetCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:instagram-publish-pet
                            {reference : The case reference, e.g. "MMN 1234"}
                            {--dry-run : Show the caption and prepare the photos without publishing}
                            {--force : Publish even if the post is closed or was already published}
                            {--tag= : Instagram username to tag on the (first) photo}
                            {--collaborator= : Instagram username to invite as collaborator}';

    /**
     * @var string
     */
    protected $description = 'Publish a case\'s public photos to our Instagram account with a written caption';

    public function handle(InstagramPetPublishing $publishing): int
    {
        $post = $publishing->find($this->argument('reference'));

        if ($post === null) {
            $this->error("No lost, found or seen post found for {$this->argument('reference')}.");

            return self::FAILURE;
        }

        $reference = $post->petable->reference();
        $blockers = $this->option('dry-run')
            ? array_filter($publishing->blockers($post), fn (string $blocker): bool => ! str_contains($blocker, 'no está configurada'))
            : $publishing->blockers($post);

        if ($blockers !== []) {
            $this->error(implode(' ', $blockers));

            return self::FAILURE;
        }

        $warnings = $publishing->warnings($post);

        if ($warnings !== [] && ! $this->option('force')) {
            $this->error(implode(' ', $warnings).' Use --force to publish anyway.');

            return self::FAILURE;
        }

        $preview = $publishing->preview($post);

        $this->line($preview['caption']);
        $this->newLine();
        $this->info(count($preview['photo_urls']).' photo(s) will be published:');

        foreach ($preview['photo_urls'] as $url) {
            $this->line("  {$url}");
        }

        if ($this->option('dry-run')) {
            $this->warn('Dry run: nothing was published.');

            return self::SUCCESS;
        }

        if (! $this->confirm("Publish {$reference} to Instagram for real?", false)) {
            $this->line('Skipped publishing.');

            return self::SUCCESS;
        }

        try {
            $record = $publishing->publishNow(
                $post,
                $preview['caption'],
                null,
                (bool) $this->option('force'),
                photoTag: $this->option('tag'),
                collaborator: $this->option('collaborator'),
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($record->status !== InstagramPostStatus::Published) {
            $this->error((string) $record->error);

            return self::FAILURE;
        }

        $this->info("Published {$reference}, media id {$record->media_id}".($record->permalink ? " ({$record->permalink})" : ''));

        return self::SUCCESS;
    }
}
