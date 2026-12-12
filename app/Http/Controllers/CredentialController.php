<?php

namespace App\Http\Controllers;

use App\Events\FormSubmitted;
use App\Http\Requests\CredentialRequest;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\Background;
use App\Models\FormSubmission;
use App\Models\Pet;
use App\Services\Credential\CredentialClaimService;
use App\Services\Credential\CredentialPrefillService;
use App\Services\Forms\FormTimingService;
use App\Traits\RemembersFormEventIds;
use App\Utils\Animals\AnimalConfig;
use App\Utils\Animals\Breeds;
use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\EarType;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use App\Utils\Enums\TailType;
use App\Utils\Forms\CredentialFormConfig;
use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The IDM form, for dogs and cats alike: species comes from the route so both
 * documents stay one form, one request and one processor.
 */
class CredentialController extends Controller
{
    use RemembersFormEventIds;

    public function __construct(
        private SEOManager $seoManager,
        private AnimalConfig $animalConfig,
        private Breeds $breeds,
        private CredentialPrefillService $prefill,
        private CredentialClaimService $claims,
    ) {
        // ...
    }

    public function create(Request $request, string $species, FormTimingService $formTiming): View
    {
        $species = $this->species($species);
        $formConfig = CredentialFormConfig::get($species);

        $this->applySeo($formConfig);

        $pet = $this->prefillPet($request, $species);

        $eventId = date('Ymd').'-'.$formConfig['formCode'].'-'.Str::random(20);
        $formTiming->start($eventId);
        $this->rememberEventId($request, $eventId);

        $prefill = $pet === null ? [] : $this->prefill->forPet($pet);

        /*
         * Flashing the prefill as old input fills every field of the wizard at
         * once, without each shared partial having to learn about IDMs.
         */
        if ($prefill !== []) {
            $request->session()->flashInput($prefill);
        }

        return view('forms.credential.shared._form', [
            'eventId' => $eventId,
            'formConfig' => $formConfig,
            'breeds' => $this->breeds->getValues($species),
            'coatColors' => $this->animalConfig->getValue($formConfig['animalConfigKey'], 'colors.coat'),
            'eyesColors' => $this->animalConfig->getValue($formConfig['animalConfigKey'], 'colors.eyes'),
            'collarColors' => $this->animalConfig->getValue('default', 'colors.collar'),
            'backgrounds' => Background::where('species', $species->value)->enabled()->get(),
            'pet' => $pet,
            'prefill' => $prefill,
            'tailTypes' => TailType::cases(),
            'coatPatterns' => CoatPattern::cases(),
            'earTypes' => EarType::cases(),
            'exposures' => CredentialExposure::cases(),
            'photoMin' => (int) config('biz.credential.photos.min'),
            'photoMax' => (int) config('biz.credential.photos.max'),
            'photoAngles' => (array) config('biz.pet_photo_angles', []),
            'acquisitionTypes' => $this->acquisitionTypes(),
        ]);
    }

    public function store(
        CredentialRequest $request,
        string $species,
        FormTimingService $formTiming,
    ): JsonResponse {
        $species = $this->species($species);
        $pet = $this->claimedPet($request);

        $eventId = $request->string('event_id')->toString();

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => $this->formType($species)->value,
            'form_id' => 'credential-'.$species->value.'-v2',
            'payload' => json_encode([
                ...$request->except(['_token', 'step_timings', 'g-recaptcha-response']),
                'pet_id' => $pet?->id,
            ]),
            'user_id' => $request->user()->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$formTiming->attributesFor($eventId, $request->input('step_timings')),
        ]);

        event(new FormSubmitted($formSubmission));

        activity()
            ->causedBy($request->user())
            ->performedOn($formSubmission)
            ->withProperties(['type' => 'info', 'event_id' => $eventId])
            ->log('cargó un formulario de IDM');

        ProcessFormSubmissionJob::dispatch($formSubmission)->onQueue('form-processing');

        return response()->json([
            'status' => 'OK',
            'redirect' => route('submissions.complete', ['token' => $eventId]),
        ]);
    }

    /**
     * The prefilled form hands back the family's own contact details, so it
     * only opens for the pet's owner.
     */
    private function prefillPet(Request $request, Species $species): ?Pet
    {
        $petId = $request->integer('pet');

        if ($petId === 0) {
            return null;
        }

        $pet = Pet::query()->findOrFail($petId);

        abort_unless($pet->species === $species->value, 404);
        abort_unless($this->claims->canClaim($pet, $request->user()), 403, 'Esta mascota no está a tu nombre.');
        abort_if($this->claims->alreadyHasCredential($pet), 409, 'Esta mascota ya tiene un IDM emitido.');

        return $pet;
    }

    private function claimedPet(CredentialRequest $request): ?Pet
    {
        $petId = $request->integer('pet_id');

        if ($petId === 0) {
            return null;
        }

        $pet = Pet::query()->findOrFail($petId);

        abort_unless($this->claims->canClaim($pet, $request->user()), 403, 'Esta mascota no está a tu nombre.');
        abort_if($this->claims->alreadyHasCredential($pet), 409, 'Esta mascota ya tiene un IDM emitido.');

        return $pet;
    }

    /**
     * @return array<string, string>
     */
    private function acquisitionTypes(): array
    {
        return [
            'A' => 'Adoptada',
            'B' => 'Nació en casa',
            'R' => 'Rescatada',
            'T' => 'En tránsito',
            'P' => 'Comprada',
            'O' => 'Otro',
        ];
    }

    private function species(string $species): Species
    {
        return match ($species) {
            'caninos' => Species::DOG,
            'felinos' => Species::CAT,
            default => abort(404),
        };
    }

    private function formType(Species $species): FormType
    {
        return $species === Species::DOG ? FormType::CREDENTIAL_DOG : FormType::CREDENTIAL_CAT;
    }

    /**
     * The form is a conversion page: it carries its own social card and stays
     * indexable, but the landing is the one written to be found.
     *
     * @param  array<string, mixed>  $formConfig
     */
    private function applySeo(array $formConfig): void
    {
        $species = $formConfig['petType'];

        // SEOTools appends the site name on its own.
        $title = $formConfig['title'];
        $description = "Emití el IDM de tu {$species}: ficha con QR para que quien lo encuentre te avise, "
            .'credencial imprimible con su número, microchip y señas particulares, y el aviso de extravío '
            .'listo por si alguna vez hace falta. Documento extraoficial de Misión Mascota.';

        $this->seoManager->apply('🪪 '.$formConfig['title'], asset($formConfig['opengraph']), $description);

        \SEO::metatags()->setKeywords([
            "idm {$species}",
            "dni de {$species}",
            "credencial para {$species}s",
            'identificación de mascota',
            'misión mascota',
        ]);

        \SEO::opengraph()->setType('website');
        \SEO::opengraph()->setTitle($title);
        \SEO::opengraph()->setDescription($description);

        \SEO::twitter()->setType('summary_large_image');
        \SEO::twitter()->setTitle($title);
        \SEO::twitter()->setDescription($description);
    }
}
