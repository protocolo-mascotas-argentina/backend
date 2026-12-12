<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WebSearchRunStatus;
use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Models\WebSearchHit;
use App\Models\WebSearchRun;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebSearchRunsController extends Controller
{
    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [30, 60, 120];

    private const DEFAULT_PER_PAGE = 30;

    public function index(Request $request): View
    {
        $this->authorize('manage posts');

        $status = WebSearchRunStatus::tryFrom((string) $request->get('status', ''));
        $perPage = $this->resolvePerPage($request);

        $runs = WebSearchRun::query()
            ->with(['pet', 'triggeredBy'])
            ->withSum('aiUsages as usage_cost', 'cost')
            ->withSum('aiUsages as usage_credits', 'web_search_credits')
            ->withSum('aiUsages as usage_prompt_tokens', 'prompt_tokens')
            ->withSum('aiUsages as usage_completion_tokens', 'completion_tokens')
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->latest('started_at')
            ->paginate($perPage)
            ->withQueryString();

        $stats = [
            'all' => WebSearchRun::count(),
            'completed' => WebSearchRun::where('status', WebSearchRunStatus::Completed->value)->count(),
            'failed' => WebSearchRun::where('status', WebSearchRunStatus::Failed->value)->count(),
            'running' => WebSearchRun::where('status', WebSearchRunStatus::Running->value)->count(),
        ];

        $costs = $this->costTotals();

        return view('admin.web-search-runs.index', [
            'runs' => $runs,
            'status' => $status,
            'stats' => $stats,
            'costs' => $costs,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function show(WebSearchRun $webSearchRun): View
    {
        $this->authorize('manage posts');

        $run = $webSearchRun->load([
            'pet',
            'triggeredBy',
            'hits' => fn ($query) => $query->orderByDesc('score'),
            'images',
        ]);

        return view('admin.web-search-runs.show', [
            'run' => $run,
            'summary' => $this->labelledSummary($run),
            'currency' => (string) config('ai_pricing.currency', 'USD'),
        ]);
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * The run's platform breakdown with each group's display name resolved.
     *
     * @return array<int, array<string, mixed>>
     */
    private function labelledSummary(WebSearchRun $run): array
    {
        return array_map(
            fn (array $group): array => $group + ['label' => WebSearchHit::labelForPlatform($group['platform'])],
            $run->platformSummary()
        );
    }

    /**
     * Platform-wide AI spend, broken down per context, for the totals panel.
     *
     * @return array{currency: string, total_cost: float, web_search_cost: float, total_credits: int, by_context: array<int, array{label: string, cost: float, tokens: int}>}
     */
    private function costTotals(): array
    {
        $byContext = AiUsage::query()
            ->selectRaw('context, SUM(cost) as cost, SUM(prompt_tokens + completion_tokens + cache_read_tokens + cache_write_tokens) as tokens')
            ->groupBy('context')
            ->get()
            ->map(fn (AiUsage $row): array => [
                'label' => $row->context->label(),
                'cost' => (float) $row->cost,
                'tokens' => (int) $row->tokens,
            ])
            ->all();

        return [
            'currency' => (string) config('ai_pricing.currency', 'USD'),
            'total_cost' => (float) AiUsage::sum('cost'),
            'web_search_cost' => (float) AiUsage::sum('web_search_cost'),
            'total_credits' => (int) AiUsage::sum('web_search_credits'),
            'by_context' => $byContext,
        ];
    }
}
