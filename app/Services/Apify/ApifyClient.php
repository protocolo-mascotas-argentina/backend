<?php

namespace App\Services\Apify;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper over the Apify REST API. The Instagram scraper actor writes its
 * results to a run's default dataset; the webhook only carries a reference to
 * that dataset, so we pull the actual scraped items here.
 *
 * @see https://docs.apify.com/api/v2#/reference/datasets/item-collection
 */
class ApifyClient
{
    public function isConfigured(): bool
    {
        return ! empty(config('services.apify.token'));
    }

    /**
     * Fetch all items stored in a dataset.
     *
     * @return array<int, array<string, mixed>>
     */
    public function datasetItems(string $datasetId): array
    {
        $token = (string) config('services.apify.token');
        $baseUrl = rtrim((string) config('services.apify.base_url'), '/');

        if (empty($token)) {
            throw new RuntimeException('Apify no está configurado (APIFY_TOKEN)');
        }

        $response = Http::timeout(120)
            ->acceptJson()
            ->get("{$baseUrl}/datasets/{$datasetId}/items", [
                'token' => $token,
                'clean' => 'true',
                'format' => 'json',
            ]);

        if ($response->failed()) {
            throw new RuntimeException("Apify dataset fetch failed ({$response->status()}) for dataset {$datasetId}");
        }

        return $response->json() ?? [];
    }

    /**
     * Resolve a run's default dataset id, used to replay an import when only the
     * run id is known (the webhook payload is no longer available).
     */
    public function runDatasetId(string $runId): string
    {
        $token = (string) config('services.apify.token');
        $baseUrl = rtrim((string) config('services.apify.base_url'), '/');

        if (empty($token)) {
            throw new RuntimeException('Apify no está configurado (APIFY_TOKEN)');
        }

        $response = Http::timeout(30)
            ->acceptJson()
            ->get("{$baseUrl}/actor-runs/{$runId}", ['token' => $token]);

        if ($response->failed()) {
            throw new RuntimeException("Apify run fetch failed ({$response->status()}) for run {$runId}");
        }

        $datasetId = (string) ($response->json('data.defaultDatasetId') ?? '');

        if ($datasetId === '') {
            throw new RuntimeException("Apify run {$runId} has no default dataset");
        }

        return $datasetId;
    }
}
