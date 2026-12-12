<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Jobs\External\ImportApifyRunJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives Apify webhook callbacks fired when the scheduled Instagram scraper
 * actor finishes a run. The payload carries only run metadata (per the template
 * configured in Apify) — the scraped posts live in the run's default dataset,
 * fetched asynchronously by {@see ImportApifyRunJob}.
 */
class ApifyInstagramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->secretMatches($request)) {
            Log::warning('Apify webhook secret verification failed', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['error' => 'Invalid secret'], 401);
        }

        if (! config('biz.external_import.enabled')) {
            return response()->json(['message' => 'External import disabled'], 202);
        }

        $datasetId = (string) $request->input('resource.defaultDatasetId', '');
        $runId = (string) $request->input('resource.id', '');
        $eventType = (string) $request->input('eventType', '');

        if ($datasetId === '') {
            Log::warning('Apify webhook received without defaultDatasetId', [
                'eventType' => $eventType,
                'runId' => $runId,
            ]);

            return response()->json(['error' => 'Missing defaultDatasetId'], 422);
        }

        ImportApifyRunJob::dispatch($datasetId, $runId);

        Log::info('Apify webhook accepted', [
            'eventType' => $eventType,
            'runId' => $runId,
            'datasetId' => $datasetId,
        ]);

        return response()->json(['message' => 'Accepted'], 202);
    }

    private function secretMatches(Request $request): bool
    {
        $secret = (string) config('services.apify.webhook_secret');

        if ($secret === '') {
            Log::warning('Apify webhook secret not configured; accepting request unverified');

            return true;
        }

        $provided = (string) ($request->header('X-Apify-Webhook-Secret')
            ?? $request->query('secret', ''));

        return hash_equals($secret, $provided);
    }
}
