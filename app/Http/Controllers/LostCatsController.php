<?php

namespace App\Http\Controllers;

use App\Events\FormSubmitted;
use App\Http\Requests\LostCatRequest;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\Background;
use App\Models\FormSubmission;
use App\Services\Posts\FreeLostPostPolicy;
use App\Services\Forms\FormFunnel;
use App\Services\Forms\FormTimingService;
use App\Services\Instructions\PetInstructionService;
use App\Services\PhotoLookup\PhotoLookupHandoff;
use App\Traits\RemembersFormEventIds;
use App\Utils\Animals\AnimalConfig;
use App\Utils\Animals\Breeds;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use App\Utils\Forms\LostPetFormConfig;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LostCatsController extends Controller
{
    use RemembersFormEventIds;

    public function __construct(
        private SEOManager $seoManager,
        private AnimalConfig $animalConfig,
        private Breeds $breeds,
        private PetInstructionService $petInstructions
    ) {
        $seoManager->apply('🐱🔴📋 Formulario Felino Perdido', asset('/storage/site/opengraph/formulario-fp.png'));
    }

    public function create(Request $request, FormTimingService $formTiming, FormFunnel $formFunnel, PhotoLookupHandoff $photoLookupHandoff, FreeLostPostPolicy $freePostPolicy)
    {
        if (! $freePostPolicy->allows($request->user())) {
            return view('forms.lost.allowance-exhausted');
        }

        $eventId = date('Ymd').'-LC-'.Str::random(20);
        $formTiming->start($eventId);
        $formFunnel->opened($eventId, FormType::LOST_CAT, $request->user());
        $this->rememberEventId($request, $eventId);
        $stagedPhotos = $photoLookupHandoff->apply($request, $eventId, Species::CAT);

        $breeds = $this->breeds->getValues(Species::CAT);
        $coatColors = $this->animalConfig->getValue('cats', 'colors.coat');
        $eyesColors = $this->animalConfig->getValue('cats', 'colors.eyes');
        $collarColors = $this->animalConfig->getValue('default', 'colors.collar');
        $backgrounds = Background::where('species', Species::CAT->value)->enabled()->get();

        $formConfig = LostPetFormConfig::get(Species::CAT);

        $instructionSet = $this->petInstructions->pendingFor(
            $request->user(),
            PostType::LOST,
            Species::CAT
        );

        return view('forms.lost.cats.form', [
            'eventId' => $eventId,
            'stagedPhotos' => $stagedPhotos,
            'instructionSet' => $instructionSet,
            'breeds' => $breeds,
            'coatColors' => $coatColors,
            'eyesColors' => $eyesColors,
            'collarColors' => $collarColors,
            'backgrounds' => $backgrounds,
            'formConfig' => $formConfig,
        ]);
    }

    public function store(LostCatRequest $request, FormTimingService $formTiming)
    {
        $this->petInstructions->guardAcceptance(
            $request->user(),
            PostType::LOST,
            Species::CAT,
            $request
        );

        $eventId = $request->get('event_id');

        $userId = $request->user()->id;

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => FormType::LOST_CAT->value,
            'form_id' => 'lost-cat-v1',
            'payload' => json_encode($request->except(['_token', 'instructions_accepted', 'step_timings'])),
            'user_id' => $userId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$formTiming->attributesFor($eventId, $request->input('step_timings')),
        ]);

        event(new FormSubmitted($formSubmission));

        ProcessFormSubmissionJob::dispatch($formSubmission)->onQueue('form-processing');

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'type' => 'info',
                'event_id' => $formSubmission->event_id,
            ])
            ->log('cargó un formulario de felino extraviado');

        return response()->json(['status' => 'OK', 'redirect' => route('submissions.complete', ['token' => $formSubmission->event_id])]);
    }
}
