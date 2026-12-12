<?php

namespace App\Http\Controllers;

use App\Events\FormSubmitted;
use App\Http\Requests\FoundDogRequest;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\FormSubmission;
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
use App\Utils\Forms\FoundPetFormConfig;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FoundDogsController extends Controller
{
    use RemembersFormEventIds;

    public function __construct(
        private SEOManager $seoManager,
        private AnimalConfig $animalConfig,
        private Breeds $breeds,
        private PetInstructionService $petInstructions
    ) {
        $seoManager->apply('🐶🟢📋 Formulario Canino Encontrado', asset('/storage/site/opengraph/formulario-ce.png'));
    }

    public function create(Request $request, FormTimingService $formTiming, FormFunnel $formFunnel, PhotoLookupHandoff $photoLookupHandoff)
    {
        $formConfig = FoundPetFormConfig::get(Species::DOG);
        $eventId = date('Ymd').'-'.$formConfig['eventIdPrefix'].'-'.Str::random(20);
        $formTiming->start($eventId);
        $formFunnel->opened($eventId, FormType::FOUND_DOG, $request->user());
        $this->rememberEventId($request, $eventId);
        $stagedPhotos = $photoLookupHandoff->apply($request, $eventId, Species::DOG);

        $breeds = $this->breeds->getValues(Species::DOG);
        $coatColors = $this->animalConfig->getValue('dogs', 'colors.coat');
        $eyesColors = $this->animalConfig->getValue('dogs', 'colors.eyes');
        $collarColors = $this->animalConfig->getValue('default', 'colors.collar');

        $instructionSet = $this->petInstructions->pendingFor(
            $request->user(),
            PostType::FOUND,
            Species::DOG
        );

        return view('forms.found.dogs.form', [
            'eventId' => $eventId,
            'stagedPhotos' => $stagedPhotos,
            'instructionSet' => $instructionSet,
            'breeds' => $breeds,
            'coatColors' => $coatColors,
            'eyesColors' => $eyesColors,
            'collarColors' => $collarColors,
            'formConfig' => $formConfig,
        ]);
    }

    public function store(FoundDogRequest $request, FormTimingService $formTiming)
    {
        $this->petInstructions->guardAcceptance(
            $request->user(),
            PostType::FOUND,
            Species::DOG,
            $request
        );

        $eventId = $request->get('event_id');
        $userId = $request->user()->id;

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => FormType::FOUND_DOG->value,
            'form_id' => 'found-dog-v1',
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
            ->log('cargó un formulario de canino encontrado');

        return response()->json(['status' => 'OK', 'redirect' => route('submissions.complete', ['token' => $formSubmission->event_id])]);
    }
}
