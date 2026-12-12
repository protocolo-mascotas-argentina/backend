<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProvinceSummaryRequest;
use App\Services\Reporting\ProvinceSummaryService;
use Illuminate\Contracts\View\View;

class ProvinceSummaryController extends Controller
{
    public function __construct(private ProvinceSummaryService $report) {}

    public function index(ProvinceSummaryRequest $request): View
    {
        $filters = $request->filters();
        $summary = $this->report->summary($filters['type']);

        return view('admin.province-summary.index', [
            'summary' => $summary,
            'totals' => $this->report->totals($summary),
            'types' => ProvinceSummaryService::TYPES,
            'type' => $filters['type'],
            'province' => $filters['province'],
            'provinceLabel' => $filters['province'] === ProvinceSummaryService::UNKNOWN_PROVINCE ? 'Sin provincia' : $filters['province'],
            'pets' => $filters['province'] === null ? null : $this->report->pets($filters['province'], $filters['type']),
        ]);
    }
}
