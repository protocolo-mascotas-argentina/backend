<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CalcoAccessRequestStatus;
use App\Enums\CalcoPrintOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCalcoSettingsRequest;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoDownloadHit;
use App\Models\CalcoPackage;
use App\Settings\CalcoSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * How the calco print files are doing: requests, packages, downloads, where
 * approved people say the calcos go and what they report having printed;
 * plus the runtime limits.
 */
class CalcoSummaryAdminController extends Controller
{
    public function index(CalcoSettings $settings): View
    {
        return view('admin.calcos.summary', [
            'requests' => CalcoAccessRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'provinces' => CalcoAccessRequest::query()
                ->where('status', CalcoAccessRequestStatus::Approved)
                ->selectRaw('province, count(*) as people, sum(quantity) as quantity')
                ->groupBy('province')
                ->orderByDesc('quantity')
                ->get(),
            'packages' => [
                'total' => CalcoPackage::query()->count(),
                'month' => CalcoPackage::query()->where('created_at', '>=', now()->startOfMonth())->count(),
                'downloadable' => CalcoPackage::query()->downloadable()->count(),
                'revoked' => CalcoPackage::query()->whereNotNull('revoked_at')->count(),
                'downloads' => CalcoDownloadHit::query()->count(),
                'never_downloaded' => CalcoPackage::query()->doesntHave('hits')->count(),
            ],
            'followups' => [
                'sent' => CalcoPackage::query()->whereNotNull('followup_sent_at')->count(),
                'answered' => CalcoPackage::query()->whereNotNull('followup_answered_at')->count(),
                'printed' => CalcoPackage::query()->where('print_outcome', CalcoPrintOutcome::Printed)->count(),
                'printed_quantity' => (int) CalcoPackage::query()->sum('printed_quantity'),
            ],
            'placements' => CalcoPackage::query()
                ->whereNotNull('placed_at')
                ->with('user')
                ->latest('followup_answered_at')
                ->limit(15)
                ->get(),
            'settings' => $settings,
        ]);
    }

    public function updateSettings(UpdateCalcoSettingsRequest $request, CalcoSettings $settings): RedirectResponse
    {
        $settings->approvalDays = (int) $request->validated('approval_days');
        $settings->packageDays = (int) $request->validated('package_days');
        $settings->monthlyPackages = (int) $request->validated('monthly_packages');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['type' => 'info', 'settings' => $request->validated()])
            ->log('cambió los límites de los archivos de calcos');

        return back()->with('success', 'Límites guardados. Rigen para los pedidos y paquetes nuevos.');
    }
}
