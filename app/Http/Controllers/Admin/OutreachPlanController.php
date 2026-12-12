<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutreachPlan;
use App\Models\Pet;
use App\Services\Outreach\BuildOutreachPlan;
use App\Utils\Enums\OutreachTargetStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Moderator entry point to the outreach plans: the list of cases already worked
 * on, and the form that builds a plan for an MMN.
 */
class OutreachPlanController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:manage social groups']);
    }

    public function index(): View
    {
        return view('admin.outreach.index', [
            'plans' => OutreachPlan::query()
                ->with(['pet', 'creator'])
                ->withCount([
                    'targets',
                    'targets as published_targets_count' => fn ($query) => $query->where('status', OutreachTargetStatus::PUBLISHED->value),
                ])
                ->latest('id')
                ->paginate(25),
        ]);
    }

    public function store(Request $request, BuildOutreachPlan $builder): RedirectResponse
    {
        $validated = $request->validate([
            'mmn' => 'required|integer|exists:pets,id',
        ], [], ['mmn' => 'MMN']);

        $pet = Pet::findOrFail($validated['mmn']);

        if ($pet->getCasePost() === null) {
            return back()->with('error', "El MMN {$pet->id} no tiene una publicación asociada.");
        }

        $plan = $builder->handle($pet, $request->user());

        return redirect()
            ->route('pet.outreach.show', $pet)
            ->with('success', $plan->targets->isEmpty()
                ? 'Lista creada, pero el directorio no tiene grupos que cubran la zona del caso. Agregalos a mano.'
                : 'Lista armada con los grupos que cubren la zona del caso.');
    }
}
