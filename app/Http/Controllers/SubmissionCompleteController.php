<?php

namespace App\Http\Controllers;

use App\Enums\QuickSightingFunnelStep;
use App\Models\Background;
use App\Models\FormSubmission;
use App\Services\QuickSighting\GuestSightingClaim;
use App\Services\QuickSighting\SightingFollowup;
use App\Services\QuickSighting\SightingFunnel;
use App\Settings\QuickSightingSettings;
use App\Utils\Enums\FormType;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class SubmissionCompleteController extends Controller
{
    public function __construct(
        private WhatsAppLinkGenerator $whatsAppLinkGenerator,
        private QuickSightingSettings $quickSightingSettings,
        private SightingFunnel $sightingFunnel,
        private SightingFollowup $sightingFollowup,
        private GuestSightingClaim $guestSightingClaim,
    ) {}

    public function __invoke(Request $request, string $token)
    {
        $formSubmission = FormSubmission::where('event_id', $token)->first();

        if (is_null($formSubmission)) {
            abort(404);
        }

        $inboxChoice = $formSubmission->fromPayload('inbox_choice');
        $backgroundId = $formSubmission->fromPayload('background_id') ?? 16;

        $background = $backgroundId ? Background::find($backgroundId) : null;

        if (in_array($formSubmission->type, [FormType::CREDENTIAL_DOG->value, FormType::CREDENTIAL_CAT->value])) {
            return view('submissions.credential.complete.index', [
                'formSubmission' => $formSubmission,
                'inboxChoice' => false,
                'background' => $background,
            ]);
        }

        $whatsAppLink = $this->whatsAppLinkGenerator->generateLink((string) config('biz.whatsapp_support_phone'), "Formulario Misión Mascota {$token} : Hola, los agendo, espero mi número de caso. Gracias.");

        if (in_array($formSubmission->type, [FormType::LOST_DOG->value, FormType::LOST_CAT->value])) {
            return view('submissions.lost.index', [
                'formSubmission' => $formSubmission,
                'inboxChoice' => false,
                'background' => $background,
                'whatsAppLink' => $whatsAppLink,
            ]);
        }

        if ($formSubmission->type === 'QS' && $this->quickSightingSettings->liveFollowupV2) {
            return $this->quickSightingFollowup($request, $formSubmission);
        }

        // Quick Sighting completion view
        if ($formSubmission->type === 'QS') {
            if ($formSubmission->quickSightseeing !== null) {
                $this->sightingFunnel->record($formSubmission->quickSightseeing, QuickSightingFunnelStep::PageOpened);
            }

            // Get photos from storage
            $folder = 'storage/uploads/'.$formSubmission->event_id;
            $photos = [];

            if (File::isDirectory(public_path($folder))) {
                $files = File::files(public_path($folder));
                foreach ($files as $file) {
                    $photos[] = asset($folder.'/'.$file->getFilename());
                }
            }

            return view('quick-sighting.complete', [
                'formSubmission' => $formSubmission,
                'photos' => $photos,
            ]);
        }

        return view('submissions.complete.index', [
            'formSubmission' => $formSubmission,
            'inboxChoice' => $inboxChoice,
            'background' => $background,
            'whatsAppLink' => $whatsAppLink,
        ]);
    }

    private function quickSightingFollowup(Request $request, FormSubmission $formSubmission): View
    {
        $quickSightseeing = $formSubmission->quickSightseeing;
        $claimable = $quickSightseeing !== null && $this->guestSightingClaim->isClaimableFrom($request, $quickSightseeing);

        if ($quickSightseeing !== null) {
            $this->sightingFunnel->record($quickSightseeing, QuickSightingFunnelStep::PageOpened);
        }

        $folder = 'storage/uploads/'.$formSubmission->event_id;
        $photo = File::isDirectory(public_path($folder))
            ? collect(File::files(public_path($folder)))->sortBy(fn ($file) => $file->getFilename())->first()
            : null;

        return view('quick-sighting.followup', [
            'formSubmission' => $formSubmission,
            'quickSightseeing' => $quickSightseeing,
            'photoUrl' => $photo ? asset($folder.'/'.$photo->getFilename()) : null,
            'zone' => $quickSightseeing?->manual_location,
            'speciesLabel' => match ($quickSightseeing?->species) {
                'CAT' => 'Gato',
                'DOG' => 'Perro',
                default => 'Mascota',
            },
            'offersToHold' => $quickSightseeing?->offersToHoldNow() ?? false,
            'initialStatus' => $quickSightseeing !== null ? $this->sightingFollowup->status($quickSightseeing, claimable: $claimable, viewer: $request->user()) : null,
        ]);
    }
}
