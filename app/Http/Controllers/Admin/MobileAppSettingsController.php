<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SightingReview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMobileAppSettingsRequest;
use App\Models\AppCarryReceipt;
use App\Models\AppCaseSubmission;
use App\Models\AppModerationReport;
use App\Models\AppRelayKnock;
use App\Models\AppStaffKey;
use App\Models\QuickSightseeing;
use App\Settings\MobileAppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Whether the phone app may send cases and sightings to the site and have
 * its knocks carried, with a glance at how many arrive and how many get confirmed.
 */
class MobileAppSettingsController extends Controller
{
    public function index(MobileAppSettings $settings): View
    {
        $this->authorize('system');

        return view('admin.mobile-app.index', [
            'settings' => $settings,
            'stats' => [
                'pending' => AppCaseSubmission::query()->pending()->count(),
                'lastWeek' => AppCaseSubmission::query()->where('created_at', '>=', now()->subWeek())->count(),
                'published' => AppCaseSubmission::query()->whereNotNull('form_submission_id')->count(),
                'closed' => AppCaseSubmission::query()->whereNotNull('closed_at')->count(),
                'knocks' => AppRelayKnock::query()->where('expires_at', '>', now())->count(),
                'sightings' => QuickSightseeing::query()->whereNotNull('app_case_id')->where('created_at', '>=', now()->subWeek())->count(),
                'sightingsPending' => QuickSightseeing::query()->where('review_status', SightingReview::Pending->value)->count(),
                'reports' => AppModerationReport::query()->whereNull('resolved_at')->count(),
                'carries' => AppCarryReceipt::query()->where('created_at', '>=', now()->subWeek())->count(),
                'staffPhones' => AppStaffKey::query()->active()->count(),
                'statPhones' => DB::table('app_stat_reports')->where('day', '>=', now()->subDays(7)->toDateString())->where('suspect', false)->distinct()->count('stats_id'),
            ],
        ]);
    }

    public function update(UpdateMobileAppSettingsRequest $request, MobileAppSettings $settings): RedirectResponse
    {
        $previous = $settings->toArray();

        $settings->acceptSubmissions = $request->boolean('accept_submissions');
        $settings->relayKnocks = $request->boolean('relay_knocks');
        $settings->acceptSightings = $request->boolean('accept_sightings');
        $settings->reviewSightings = $request->boolean('review_sightings');
        $settings->sightingReviewHours = (int) $request->validated('sighting_review_hours', $settings->sightingReviewHours);
        $settings->acceptReports = $request->boolean('accept_reports');
        $settings->acceptCarries = $request->boolean('accept_carries');
        $settings->accountLink = $request->boolean('account_link');
        $settings->acceptStats = $request->boolean('accept_stats');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $settings->toArray()])
            ->log('Ajustó la app móvil');

        return redirect()
            ->route('admin.mobile-app.index')
            ->with('success', 'Ajustes de la app guardados.');
    }
}
