<?php

namespace App\Http\Controllers;

use App\Enums\ReputationAction;
use App\Enums\ReputationLevel;
use App\Services\Reputation\ReputationOverview;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Mi confianza": the person's own paw, what earned it, what is missing for
 * the next one and, when restricted, why and how to ask for a review.
 */
class ReputationController extends Controller
{
    public function show(Request $request, ReputationOverview $overview): View
    {
        $data = $overview->for($request->user());

        return view('reputation.show', [
            ...$data,
            'isRestricted' => $data['level'] === ReputationLevel::Restricted,
            'restrictions' => ReputationAction::cases(),
            'ladder' => [ReputationLevel::Bronze, ReputationLevel::Silver, ReputationLevel::Gold],
        ]);
    }
}
