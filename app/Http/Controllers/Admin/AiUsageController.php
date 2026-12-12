<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AiUsageController extends Controller
{
    private const TRACKED_FILTER_KEYS = ['type', 'species', 'gender', 'province', 'city'];

    public function index(Request $request): View
    {
        $this->authorize('system');

        $days = (int) $request->integer('days', 30);
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $since = Carbon::now()->subDays($days);

        $base = AiUsageEvent::query()->where('created_at', '>=', $since);

        $byAction = (clone $base)
            ->selectRaw('channel, action, COUNT(*) as total')
            ->groupBy('channel', 'action')
            ->orderByDesc('total')
            ->get();

        $daily = (clone $base)
            ->selectRaw('DATE(created_at) as day, channel, COUNT(*) as total')
            ->groupBy('day', 'channel')
            ->orderBy('day')
            ->get()
            ->groupBy('day')
            ->map(fn ($rows) => [
                'api' => (int) $rows->firstWhere('channel', AiUsageEvent::CHANNEL_API)?->total,
                'mcp' => (int) $rows->firstWhere('channel', AiUsageEvent::CHANNEL_MCP)?->total,
                'total' => (int) $rows->sum('total'),
            ]);

        return view('admin.ai-usage.index', [
            'days' => $days,
            'totalCalls' => (clone $base)->count(),
            'apiCalls' => (clone $base)->where('channel', AiUsageEvent::CHANNEL_API)->count(),
            'mcpCalls' => (clone $base)->where('channel', AiUsageEvent::CHANNEL_MCP)->count(),
            'uniqueIps' => (clone $base)->whereNotNull('ip_address')->distinct()->count('ip_address'),
            'byAction' => $byAction,
            'daily' => $daily,
            'topFilters' => $this->topFilters((clone $base)),
            'matchSearches' => (clone $base)->where('action', AiUsageEvent::ACTION_MATCH)->count(),
            'matchSearchesWithResults' => (clone $base)->where('action', AiUsageEvent::ACTION_MATCH)->where('result_count', '>', 0)->count(),
            'recentMatches' => $this->recentMatches(clone $base),
        ]);
    }

    /**
     * The latest scored agent searches, each query as one readable line.
     *
     * @param  Builder<AiUsageEvent>  $query
     * @return Collection<int, array{at: string, channel: string, summary: string, results: int, top_score: int|null, user_agent: string|null}>
     */
    private function recentMatches(Builder $query): Collection
    {
        return $query->where('action', AiUsageEvent::ACTION_MATCH)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (AiUsageEvent $event): array => [
                'at' => $event->created_at->format('Y-m-d H:i'),
                'channel' => $event->channel,
                'summary' => collect($event->filters ?? [])
                    ->map(fn (mixed $value, string $key): string => $key.': '.(is_array($value) ? implode('+', $value) : $value))
                    ->implode(' · '),
                'results' => (int) $event->result_count,
                'top_score' => $event->top_score,
                'user_agent' => $event->user_agent,
            ]);
    }

    /**
     * Aggregate the most-used filter values from the stored JSON payloads.
     *
     * @param  Builder<AiUsageEvent>  $query
     * @return array<string, array<string, int>>
     */
    private function topFilters(Builder $query): array
    {
        $tally = array_fill_keys(self::TRACKED_FILTER_KEYS, []);

        $query->whereNotNull('filters')
            ->select('filters')
            ->lazy()
            ->each(function (AiUsageEvent $event) use (&$tally): void {
                foreach (self::TRACKED_FILTER_KEYS as $key) {
                    $value = $event->filters[$key] ?? null;

                    if ($value === null || $value === '') {
                        continue;
                    }

                    $value = (string) $value;
                    $tally[$key][$value] = ($tally[$key][$value] ?? 0) + 1;
                }
            });

        return collect($tally)
            ->map(fn (array $values): array => collect($values)
                ->sortDesc()
                ->take(5)
                ->all())
            ->filter(fn (array $values): bool => $values !== [])
            ->all();
    }
}
