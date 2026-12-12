<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFormFunnelRequest;
use App\Services\Forms\FormFunnel;
use App\Services\Forms\FormTimingService;
use Illuminate\Http\Response;

class FormFunnelController extends Controller
{
    /**
     * Only forms this session served are counted, so nobody can report
     * progress on a form someone else opened.
     */
    public function store(ReportFormFunnelRequest $request, FormFunnel $funnel, FormTimingService $formTiming): Response
    {
        $eventId = $request->validated('event_id');

        if ($formTiming->isOpen($eventId)) {
            $funnel->report(
                $eventId,
                $request->stage(),
                (string) $request->validated('step'),
                (string) $request->validated('field'),
            );
        }

        return response()->noContent();
    }
}
