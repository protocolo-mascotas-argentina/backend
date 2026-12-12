<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DashboardPersona;
use App\Enums\JourneyPhase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JourneyStepRequest;
use App\Models\JourneyStep;
use App\Utils\Enums\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The journey catalog: the steps every case walks, their copy and their timing.
 * Editing here changes what future mails say and what open cases still see, but
 * never touches what a family already ticked off.
 */
class AdminJourneyStepsController extends Controller
{
    public function index(): View
    {
        $this->authorize('system');

        return view('admin.journey.index', [
            'steps' => JourneyStep::withCount('states')->ordered()->get()->groupBy('persona'),
            'personas' => $this->personas(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('system');

        return view('admin.journey.create', $this->formData());
    }

    public function store(JourneyStepRequest $request): RedirectResponse
    {
        $this->authorize('system');

        JourneyStep::create($request->validated());

        return redirect()
            ->route('admin.journey.index')
            ->with('success', 'Paso creado. Se va a sumar a los casos abiertos que correspondan.');
    }

    public function edit(JourneyStep $journeyStep): View
    {
        $this->authorize('system');

        return view('admin.journey.edit', array_merge($this->formData(), ['step' => $journeyStep]));
    }

    public function update(JourneyStepRequest $request, JourneyStep $journeyStep): RedirectResponse
    {
        $this->authorize('system');

        $journeyStep->update($request->validated());

        return redirect()
            ->route('admin.journey.index')
            ->with('success', 'Paso actualizado.');
    }

    /**
     * Deleting only retires the step: the cases that already walked it keep
     * their history, and the checklist stops offering it.
     */
    public function destroy(JourneyStep $journeyStep): RedirectResponse
    {
        $this->authorize('system');

        $journeyStep->update(['is_active' => false]);
        $journeyStep->delete();

        return redirect()
            ->route('admin.journey.index')
            ->with('success', 'Paso dado de baja.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'personas' => $this->personas(),
            'phases' => JourneyPhase::cases(),
            'speciesOptions' => [Species::ANY, Species::DOG, Species::CAT],
            'actionKeys' => array_keys((array) config('journey.handlers', [])),
        ];
    }

    /**
     * Only the personas that actually walk a journey.
     *
     * @return array<int, DashboardPersona>
     */
    private function personas(): array
    {
        return [DashboardPersona::Family, DashboardPersona::Transit];
    }
}
