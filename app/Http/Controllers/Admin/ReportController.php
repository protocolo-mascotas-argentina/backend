<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reporting\PetReportFilter;
use App\Services\Reporting\PetReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, PetReportService $reportService)
    {
        $filters = PetReportFilter::from($request->only(['type', 'preset']));
        $pets = $reportService->getPets($filters);

        return view('admin.reports.index', compact('pets', 'filters'));
    }
}
