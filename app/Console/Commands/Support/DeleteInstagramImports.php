<?php

namespace App\Console\Commands\Support;

use App\Actions\PurgeExternalPost;
use App\Models\ExternalPost;
use App\Utils\Enums\Source;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

class DeleteInstagramImports extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:delete-instagram-imports
        {--execute : Actually delete. Without it the command only reports what it would delete}
        {--force : Skip the confirmation prompt}
        {--limit= : Only delete the first N imports, oldest first}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete every post imported from Instagram, along with the pets, posts, submissions, contacts, locations and photos they created';

    /**
     * Execute the console command.
     */
    public function handle(PurgeExternalPost $purgeExternalPost): int
    {
        $limit = $this->resolveLimit();

        if ($limit === false) {
            $this->error('The --limit option must be a positive whole number.');

            return self::FAILURE;
        }

        $total = $this->query()->count();

        if ($total === 0) {
            $this->info('No Instagram imports found. Nothing to delete.');

            return self::SUCCESS;
        }

        $selected = $limit === null ? $total : min($limit, $total);

        $this->reportScope($total, $selected);

        if (! $this->option('execute')) {
            $this->comment('Dry run: nothing was deleted. Re-run with --execute to delete for good.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Delete {$selected} Instagram import(s) and everything they created? This cannot be undone.")) {
            $this->comment('Nothing was deleted.');

            return self::SUCCESS;
        }

        return $this->purge($purgeExternalPost, $limit, $selected);
    }

    private function purge(PurgeExternalPost $purgeExternalPost, ?int $limit, int $selected): int
    {
        $counts = ['imports' => 0, 'submissions' => 0, 'posts' => 0, 'pets' => 0, 'contacts' => 0, 'locations' => 0, 'photos' => 0];
        $failures = [];

        $bar = $this->output->createProgressBar($selected);
        $bar->start();

        /*
         * Re-queried in chunks of ids rather than held in memory: the purge
         * deletes rows underneath any cursor, and the id list is all that is
         * needed to load each import fresh right before it is deleted.
         */
        foreach ($this->selectedIds($limit) as $id) {
            $import = ExternalPost::withTrashed()->find($id);

            if ($import === null) {
                $bar->advance();

                continue;
            }

            try {
                $summary = $purgeExternalPost->execute($import);

                $counts['imports']++;
                $counts['submissions'] += $summary['form_submission'] === null ? 0 : 1;
                $counts['posts'] += $summary['post'] === null ? 0 : 1;
                $counts['pets'] += $summary['pet'] === null ? 0 : 1;
                $counts['contacts'] += $summary['contact'] === null ? 0 : 1;
                $counts['locations'] += $summary['location'] === null ? 0 : 1;
                $counts['photos'] += $summary['files'] ? 1 : 0;
            } catch (Throwable $e) {
                $failures[] = "#{$import->id} ({$import->external_id}): {$e->getMessage()}";
                Log::error("Failed purging ExternalPost #{$import->id}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->table(['What', 'Deleted'], [
            ['Instagram imports', $counts['imports']],
            ['Form submissions', $counts['submissions']],
            ['Posts (lost/found/seen)', $counts['posts']],
            ['Pets (with their media)', $counts['pets']],
            ['Contacts', $counts['contacts']],
            ['Locations', $counts['locations']],
            ['Photo folders', $counts['photos']],
        ]);

        if ($failures !== []) {
            $this->error(count($failures).' import(s) could not be deleted:');

            foreach ($failures as $failure) {
                $this->line('  '.$failure);
            }

            return self::FAILURE;
        }

        $this->info("{$counts['imports']} Instagram import(s) were deleted for good.");

        return self::SUCCESS;
    }

    private function reportScope(int $total, int $selected): void
    {
        $this->line("Instagram imports found: {$total}");

        if ($selected !== $total) {
            $this->line("Limited to the oldest {$selected}.");
        }

        $rows = $this->query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (int $count, string $status): array => [$status, $count])
            ->values()
            ->all();

        $this->table(['Status', 'Imports'], $rows);
    }

    /**
     * @return array<int, int>
     */
    private function selectedIds(?int $limit): array
    {
        return $this->query()
            ->orderBy('id')
            ->when($limit !== null, fn ($query) => $query->limit($limit))
            ->pluck('id')
            ->all();
    }

    /**
     * Trashed imports count too: a soft-deleted row still holds the unique
     * external_id and still points at a pet that is very much alive.
     */
    private function query(): Builder
    {
        return ExternalPost::withTrashed()->source(Source::Instagram);
    }

    private function resolveLimit(): int|false|null
    {
        $limit = $this->option('limit');

        if ($limit === null) {
            return null;
        }

        if (! ctype_digit((string) $limit) || (int) $limit < 1) {
            return false;
        }

        return (int) $limit;
    }
}
