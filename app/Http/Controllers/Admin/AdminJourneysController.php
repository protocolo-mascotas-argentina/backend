<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DashboardPersona;
use App\Enums\JourneyPhase;
use App\Http\Controllers\Controller;
use App\Models\JourneyProgress;
use App\Models\JourneyStepState;
use App\Services\Journey\BuildJourney;
use App\Services\Journey\JourneyOverview;
use App\Services\Journey\PresentJourney;
use App\Services\Journey\SyncJourneyProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * How the cases are actually walking their journey, for the team.
 *
 * Read only on purpose: a moderator looks here to find the families who are
 * stuck and needs to reach out, not to tick steps off on their behalf. Marking
 * a step done that nobody did would make the progress bar lie to the family.
 *
 * Gated on `manage posts`, which is root, admin and moderator — the panel shows
 * the contact address of every case, so support and volunteers stay out.
 */
class AdminJourneysController extends Controller
{
    public function __construct(
        private JourneyOverview $overview,
        private PresentJourney $presenter,
        private BuildJourney $builder,
        private SyncJourneyProgress $sync,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('manage posts');

        $filters = [
            'persona' => $request->query('recorrido'),
            'state' => $request->query('estado'),
            'search' => $request->query('buscar'),
        ];

        $progresses = $this->overview->paginate($filters);

        return view('admin.journeys.index', [
            'filters' => $filters,
            'stats' => $this->overview->stats($filters),
            'progresses' => $progresses,
            'rows' => collect($progresses->items())->map(fn (JourneyProgress $p): array => $this->overview->summarise($p)),
            'personas' => [DashboardPersona::Family, DashboardPersona::Transit],
            'states' => [
                'untouched' => 'Sin empezar',
                'stalled' => 'Estancados',
                'complete' => 'Al día',
            ],
            'stalledDays' => JourneyOverview::STALLED_DAYS,
        ]);
    }

    public function show(Request $request, JourneyProgress $journey): View
    {
        $this->authorize('manage posts');

        $pet = $journey->pet;

        abort_if($pet === null, 404, 'El caso de este recorrido ya no existe.');

        $this->builder->handle($pet);
        $this->sync->handle($journey->refresh());

        $journey->load(['states.step', 'states.completer'])->setRelation('pet', $pet);

        return view('admin.journeys.show', [
            'progress' => $journey,
            'pet' => $pet,
            'summary' => $this->overview->summarise($journey),
            'journey' => $this->presenter->handle($journey),
            'timeline' => $this->timeline($journey),
            'phases' => JourneyPhase::cases(),
        ]);
    }

    /**
     * Everything that happened on this journey, newest first, so a moderator can
     * see whether the family is working through it or has gone quiet.
     *
     * @return array<int, array<string, mixed>>
     */
    private function timeline(JourneyProgress $progress): array
    {
        return $progress->states
            ->filter(fn (JourneyStepState $state): bool => $state->step !== null
                && ($state->completed_at !== null || $state->emailed_at !== null))
            ->flatMap(function (JourneyStepState $state): array {
                $events = [];

                if ($state->emailed_at !== null) {
                    $events[] = [
                        'at' => $state->emailed_at,
                        'kind' => 'emailed',
                        'label' => 'Enviado por correo',
                        'title' => $state->step->title,
                        'by' => null,
                    ];
                }

                if ($state->completed_at !== null) {
                    $events[] = [
                        'at' => $state->completed_at,
                        'kind' => 'done',
                        'label' => $state->source->value === 'A' ? 'Detectado por la plataforma' : 'Marcado por la familia',
                        'title' => $state->step->title,
                        'by' => $state->completer?->name,
                    ];
                }

                return $events;
            })
            ->sortByDesc('at')
            ->values()
            ->all();
    }
}
