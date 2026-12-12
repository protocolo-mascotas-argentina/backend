<?php

namespace App\Http\Controllers\Store;

use App\Enums\CalcoAccessRequestStatus;
use App\Enums\CalcoPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCalcoAccessRequestRequest;
use App\Services\Calcos\CalcoAccess;
use App\Services\Calcos\CalcoAccessReview;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Asking for the calco print files. A person whose earlier access ran out
 * finds the form filled with what they told us last time.
 */
class CalcoAccessRequestController extends Controller
{
    public function create(Request $request, CalcoAccess $access): View|RedirectResponse
    {
        $user = $request->user();

        if (! $access->canRequest($user)) {
            return redirect()->route('store.calcos.print')->with('calcos', 'Por ahora no hay un pedido nuevo para hacer.');
        }

        return view('store.calcos.solicitar', [
            'models' => $access->requestableModels($user),
            'previous' => $user->calcoAccessRequests()->latest('id')->first(),
            'provinces' => array_keys(config('biz.geo.states')),
            'placements' => CalcoPlacement::cases(),
        ]);
    }

    public function store(StoreCalcoAccessRequestRequest $request, CalcoAccessReview $review): RedirectResponse
    {
        try {
            $accessRequest = $review->submit($request->user(), $request->details(), $request->modelIds());
        } catch (DomainException $exception) {
            return redirect()->route('store.calcos.print')->with('calcos', $exception->getMessage());
        }

        if ($accessRequest->status === CalcoAccessRequestStatus::Approved) {
            return redirect()->route('store.calcos.print')
                ->with('calcos', '¡Listo! Tu colaboración confirmada te habilita los archivos sin esperar la revisión.');
        }

        return redirect()->route('store.calcos.print')
            ->with('calcos', '¡Gracias! Recibimos tu pedido. Lo revisamos y te avisamos por email.');
    }
}
