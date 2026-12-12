<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CalcoAccessRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveCalcoAccessRequestRequest;
use App\Http\Requests\Admin\RejectCalcoAccessRequestRequest;
use App\Models\CalcoAccessRequest;
use App\Models\CalcoModel;
use App\Services\Calcos\CalcoAccessReview;
use App\Settings\CalcoSettings;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The queue of requests for the calco print files: who asks, for what and
 * where the calcos will go, with approve, reject and block at hand.
 */
class CalcoAccessRequestsAdminController extends Controller
{
    private const int PER_PAGE = 20;

    public function index(Request $request, CalcoSettings $settings): View
    {
        $status = CalcoAccessRequestStatus::tryFrom((string) $request->query('estado')) ?? CalcoAccessRequestStatus::Pending;

        return view('admin.calcos.requests', [
            'status' => $status,
            'statuses' => CalcoAccessRequestStatus::cases(),
            'counts' => CalcoAccessRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'requests' => CalcoAccessRequest::query()
                ->where('status', $status)
                ->with(['user.calcoAccessBlock', 'requestedModels', 'approvedModels', 'reviewer'])
                ->orderBy($status === CalcoAccessRequestStatus::Pending ? 'created_at' : 'reviewed_at', $status === CalcoAccessRequestStatus::Pending ? 'asc' : 'desc')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'models' => CalcoModel::query()->published()->orderBy('sort_order')->orderBy('id')->get(),
            'approvalDays' => $settings->approvalDays,
        ]);
    }

    public function approve(ApproveCalcoAccessRequestRequest $request, CalcoAccessRequest $calcoAccessRequest, CalcoAccessReview $review): RedirectResponse
    {
        try {
            $review->approve($calcoAccessRequest, $request->user(), $request->modelIds(), $request->validated('note'));
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Aprobado el pedido de {$calcoAccessRequest->user->name}. Le avisamos por email.");
    }

    public function reject(RejectCalcoAccessRequestRequest $request, CalcoAccessRequest $calcoAccessRequest, CalcoAccessReview $review): RedirectResponse
    {
        try {
            $review->reject($calcoAccessRequest, $request->user(), $request->validated('note'));
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Rechazado el pedido de {$calcoAccessRequest->user->name}. Le avisamos por email.");
    }
}
