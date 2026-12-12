<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQuickPostSettingsRequest;
use App\Models\FormSubmission;
use App\Models\PostDraft;
use App\Services\QuickPost\QuickPostPublisher;
use App\Settings\QuickPostSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The switch of the quick post form, with a glance at how it is used.
 */
class QuickPostSettingsController extends Controller
{
    public function index(QuickPostSettings $settings): View
    {
        $this->authorize('system');

        $quick = FormSubmission::query()->where('form_id', 'like', QuickPostPublisher::FORM_ID_PREFIX.'%');

        return view('admin.quick-post.index', [
            'settings' => $settings,
            'stats' => [
                'publishedToday' => (clone $quick)->where('created_at', '>=', now()->startOfDay())->count(),
                'publishedWeek' => (clone $quick)->where('created_at', '>=', now()->subDays(7))->count(),
                'waitingForAccount' => PostDraft::query()->pending()->whereNotNull('payload')->count(),
                'openDrafts' => PostDraft::query()->pending()->whereNull('payload')->count(),
            ],
        ]);
    }

    public function update(UpdateQuickPostSettingsRequest $request, QuickPostSettings $settings): RedirectResponse
    {
        $previous = $settings->toArray();

        $settings->enabled = $request->boolean('enabled');
        $settings->dailyLimit = (int) $request->validated('daily_limit');
        $settings->publishBeforeVerify = $request->boolean('publish_before_verify');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['from' => $previous, 'to' => $settings->toArray()])
            ->log('Ajustó la publicación rápida');

        return redirect()
            ->route('admin.quick-post.index')
            ->with('success', 'Ajustes de publicación rápida guardados.');
    }
}
