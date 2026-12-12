<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reporting\FormFunnelStatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class FormFunnelStatsController extends Controller
{
    public function __construct(private FormFunnelStatsService $stats) {}

    public function index(Request $request): View
    {
        $this->authorize('system');

        return view('admin.form-funnel.index', $this->stats->forPeriod(
            $request->integer('days', 30),
            (string) $request->string('kind', 'all'),
        ) + [
            'periods' => FormFunnelStatsService::PERIODS,
            'kinds' => ['all' => 'Todos', 'lost' => 'Perdidos', 'found' => 'Encontrados'],
        ]);
    }
}
