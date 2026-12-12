<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FollowupAppClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FollowupAppClientsController extends Controller
{
    public function index(Request $request): View
    {
        $days = max(1, min(365, (int) $request->integer('days', 30)));
        $activeSince = now()->subDays($days);

        $metrics = [
            'installed_total' => FollowupAppClient::query()->where('is_installed', true)->count(),
            'subscribed_total' => FollowupAppClient::query()->where('is_subscribed', true)->count(),
            'active_installed' => FollowupAppClient::query()
                ->where('is_installed', true)
                ->where('last_seen_at', '>=', $activeSince)
                ->count(),
            'active_subscribed' => FollowupAppClient::query()
                ->where('is_subscribed', true)
                ->where('last_seen_at', '>=', $activeSince)
                ->count(),
            'active_clients' => FollowupAppClient::query()
                ->where('last_seen_at', '>=', $activeSince)
                ->count(),
            'linked_users' => FollowupAppClient::query()
                ->whereNotNull('user_id')
                ->count(),
        ];

        $clients = FollowupAppClient::query()
            ->with('user:id,name,email')
            ->orderByDesc('last_seen_at')
            ->paginate(50)
            ->withQueryString();

        return view('admin.followup-app-clients.index', [
            'clients' => $clients,
            'metrics' => $metrics,
            'days' => $days,
        ]);
    }
}
