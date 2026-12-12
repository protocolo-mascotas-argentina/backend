<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reporting\FormTimingStatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class FormTimingStatsController extends Controller
{
    public function __construct(private FormTimingStatsService $stats) {}

    public function index(Request $request): View
    {
        $this->authorize('system');

        $days = (int) $request->integer('days', 30);

        return view('admin.form-timing.index', $this->stats->forPeriod($days) + [
            'periods' => FormTimingStatsService::PERIODS,
        ]);
    }
}
