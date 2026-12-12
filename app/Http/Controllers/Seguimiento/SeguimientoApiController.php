<?php

namespace App\Http\Controllers\Seguimiento;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seguimiento\ClientHeartbeatRequest;
use App\Http\Requests\Seguimiento\UpdatesRequest;
use App\Models\FollowupAppClient;
use App\Models\Pet;
use App\Services\Seguimiento\UpdatesAggregator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeguimientoApiController extends Controller
{
    public function lookup(Request $request, Pet $pet): JsonResponse
    {
        $aggregator = new UpdatesAggregator($request->user());

        $summary = $aggregator->summary($pet);

        if ($summary['post_type'] === null) {
            return response()->json(['error' => 'not_found'], 404);
        }

        return response()->json($summary);
    }

    public function updates(UpdatesRequest $request): JsonResponse
    {
        $petIds = $request->petIds();
        if ($petIds === []) {
            return response()->json([
                'server_time' => now()->toIso8601String(),
                'pets' => (object) [],
            ]);
        }

        $aggregator = new UpdatesAggregator($request->user());

        $payload = $aggregator->build($petIds, $request->since());

        return response()->json($payload);
    }

    public function version(): JsonResponse
    {
        $manifest = public_path('build/manifest.json');
        $sw = public_path('seguimiento/sw.js');

        $hash = file_exists($manifest)
            ? (string) filemtime($manifest)
            : (string) (file_exists($sw) ? filemtime($sw) : 0);

        return response()->json([
            'hash' => $hash,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function heartbeat(ClientHeartbeatRequest $request): JsonResponse
    {
        $data = $request->validated();

        $client = FollowupAppClient::query()->firstOrNew([
            'client_id' => $data['client_id'],
        ]);

        $isInstalled = (bool) ($data['is_installed'] ?? false);
        $isSubscribed = (bool) ($data['is_subscribed'] ?? false);

        if ($isInstalled && $client->installed_at === null) {
            $client->installed_at = now();
        }

        if ($isSubscribed && $client->subscribed_at === null) {
            $client->subscribed_at = now();
        }

        if ($request->user() !== null) {
            $client->user_id = $request->user()->id;
        }

        $client->is_installed = $isInstalled;
        $client->is_subscribed = $isSubscribed;
        $client->followed_count = (int) ($data['followed_count'] ?? 0);
        $client->notifications_enabled = (bool) ($data['notifications_enabled'] ?? false);
        $client->platform = $data['platform'] ?? null;
        $client->app_version = $data['app_version'] ?? null;
        $client->last_seen_at = now();
        $client->last_ip = $request->ip();
        $client->last_user_agent = Str::limit((string) $request->userAgent(), 255, '');
        $client->save();

        return response()->json([
            'ok' => true,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
