<?php

namespace App\Http\Controllers;

use App\Events\ReunitedPetSubmitted;
use App\Http\Requests\ReunitedPetRequest;
use App\Models\FormSubmission;
use App\Models\Pet;
use App\Services\Credential\CredentialClaimService;
use App\Services\Forms\FormTimingService;
use App\Services\Process\ProcessReunitedPet;
use App\Services\Reunions\ReunionWall;
use App\Utils\Enums\FormType;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReunitedPetController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function create(Pet $pet, Request $request, FormTimingService $formTiming)
    {
        $eventId = date('Ymd').'-RP-'.Str::random(20);
        $formTiming->start($eventId);

        $postModel = $pet->lostPet ?? $pet->foundPet ?? $pet->seenPet;

        $image = $postModel?->getThumbnailURL();

        $title = "Avisar Reencuentro de {$pet->name} (MMN{$pet->id})";
        $description = "¿Se reencontró {$pet->name} con su familia? Reportá el feliz reencuentro para marcar esta mascota como reencontrada y dar de baja la publicación con éxito.";

        $this->seoManager->apply($title, $image, $description);

        $isGuest = auth()->guest();

        $steps = $isGuest
            ? ['welcome', 'contact', 'story', 'date', 'extras', 'review']
            : ['welcome', 'story', 'date', 'extras', 'review'];

        return view('forms.reunited.pets.form', [
            'pet' => $pet,
            'petId' => $pet->id,
            'species' => $pet->species,
            'eventId' => $eventId,
            'postImage' => $image,
            'sources' => config('biz.reunited.sources', []),
            'steps' => $steps,
        ]);
    }

    public function store(Pet $pet, ReunitedPetRequest $request, ProcessReunitedPet $processReunitedPet, FormTimingService $formTiming)
    {
        $eventId = $request->get('event_id');

        $userId = auth()->user()?->id;

        $payload = $request->except('_token');

        $payload['pet_species'] = $pet->species;
        $payload['pet_name'] = $pet->name;
        $payload['pet_gender'] = $pet->gender;

        $payload['lost_token'] = $pet->lostPet?->token;
        $payload['found_token'] = $pet->foundPet?->token;
        $payload['seen_token'] = $pet->seenPet?->token;

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'payload' => json_encode($payload),
            'user_id' => $userId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$formTiming->attributesFor($eventId, $request->input('step_timings')),
        ]);

        $processReunitedPet->execute($formSubmission);

        event(new ReunitedPetSubmitted(
            $formSubmission,
            $pet,
            is_null($formSubmission->refresh()->reportable_id),
        ));

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'type' => 'info',
                'event_id' => $formSubmission->event_id,
            ])
            ->log('cargó un formulario de reencuentro de mascota');

        return response()->json([
            'status' => 'OK',
            'redirect' => route('pet.action.reunited.thanks', [$pet, $formSubmission->event_id]),
        ]);
    }

    public function thanks(Pet $pet, FormSubmission $formSubmission, CredentialClaimService $claims, ReunionWall $wall): View
    {
        abort_unless($formSubmission->type === FormType::REUNITED_PET->value, 404);
        abort_unless($this->submissionBelongsToPet($formSubmission, $pet), 404);

        $reunitedPet = $formSubmission->reportable;

        $isPending = is_null($formSubmission->reportable_id);

        $testimonial = trim((string) ($reunitedPet?->testimonial ?? $formSubmission->fromPayload('testimonial')));
        $testimonialConsent = (bool) ($reunitedPet?->testimonial_consent ?? $formSubmission->fromPayload('testimonial_consent'));

        $postModel = $pet->lostPet ?? $pet->foundPet ?? $pet->seenPet;

        $title = "¡{$pet->name} volvió a casa! 💜";
        $description = "Gracias por avisarnos el reencuentro de {$pet->name}. Su publicación queda cerrada y sus datos de contacto protegidos.";

        $this->seoManager->apply($title, $postModel?->getThumbnailURL(), $description);

        /*
         * The reunion is never blocked by an offer: the IDM is shown here, once
         * the good news is already confirmed on screen.
         */
        $showCredentialOffer = ! $claims->alreadyHasCredential($pet)
            && in_array($pet->species, ['D', 'C'], true);

        return view('forms.reunited.pets.thanks', [
            'pet' => $pet,
            'showCredentialOffer' => $showCredentialOffer,
            'credentialUrl' => $showCredentialOffer
                ? route($pet->species === 'C' ? 'credential-cats.create' : 'credential-dogs.create', ['pet' => $pet->id])
                : null,
            'formSubmission' => $formSubmission,
            'isPending' => $isPending,
            'hasTestimonial' => $testimonial !== '' && $testimonialConsent,
            'testimonial' => $testimonial,
            'donationUrl' => config('donations.url'),
            'reunionsTotal' => $wall->stats()['total'],
        ]);
    }

    /**
     * The submission carries the post tokens it closed. Only serve the thanks
     * page when those tokens still belong to the pet named in the URL.
     */
    private function submissionBelongsToPet(FormSubmission $formSubmission, Pet $pet): bool
    {
        $submitted = array_filter([
            $formSubmission->fromPayload('lost_token'),
            $formSubmission->fromPayload('found_token'),
            $formSubmission->fromPayload('seen_token'),
        ]);

        $owned = array_filter([
            $pet->lostPet?->token,
            $pet->foundPet?->token,
            $pet->seenPet?->token,
        ]);

        return count(array_intersect($submitted, $owned)) > 0;
    }
}
