<?php

namespace App\Jobs\External;

use App\Models\ExternalPost;
use App\Models\InstagramAccount;
use App\Services\Apify\ApifyClient;
use App\Utils\Enums\ExternalPostStatus;
use App\Utils\Enums\Source;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pulls the scraped Instagram posts from an Apify run's default dataset and
 * upserts one {@see ExternalPost} per post (deduped by Instagram shortcode),
 * then hands each new/unfinished post to the per-post import pipeline.
 */
class ImportApifyRunJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $datasetId,
        public string $runId = '',
    ) {}

    public function handle(ApifyClient $apify): void
    {
        $items = $apify->datasetItems($this->datasetId);

        Log::info('Apify run import started', [
            'runId' => $this->runId,
            'datasetId' => $this->datasetId,
            'count' => count($items),
        ]);

        foreach ($items as $item) {
            $this->importItem((array) $item);
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function importItem(array $item): void
    {
        $externalId = $this->externalId($item);

        if ($externalId === null) {
            Log::warning('Apify item skipped: no shortcode/id', ['runId' => $this->runId]);

            return;
        }

        $post = ExternalPost::withTrashed()->firstOrNew(['external_id' => $externalId]);

        if ($post->trashed()) {
            return;
        }

        if ($post->exists && in_array($post->status, [ExternalPostStatus::Processed, ExternalPostStatus::Enriched], true)) {
            return;
        }

        $handle = (string) (Arr::get($item, 'ownerUsername') ?? '');

        $post->fill([
            'source' => Source::Instagram->value,
            'original_url' => Arr::get($item, 'url') ?? "https://www.instagram.com/p/{$externalId}/",
            'handle' => $handle !== '' ? $handle : null,
            'instagram_account_id' => $this->resolveAccountId($handle),
            'apify_run_id' => $this->runId !== '' ? $this->runId : null,
            'raw' => $item,
            'status' => ExternalPostStatus::Pending->value,
            'error' => null,
            'imported_at' => now(),
        ]);

        if (empty($post->event_id)) {
            $post->event_id = date('Ymd').'-IG-'.Str::random(20);
        }

        $post->save();

        DownloadExternalPostImagesJob::dispatch($post->id);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function externalId(array $item): ?string
    {
        $id = Arr::get($item, 'shortCode')
            ?? Arr::get($item, 'shortcode')
            ?? Arr::get($item, 'id');

        return $id ? (string) $id : null;
    }

    private function resolveAccountId(string $handle): ?int
    {
        if ($handle === '') {
            return null;
        }

        return InstagramAccount::where('handle', $handle)->value('id');
    }
}
