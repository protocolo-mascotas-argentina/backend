<?php

namespace App\Services\Process;

use App\Events\PetReunited;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Models\Testimonial;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;

class ProcessReunitedPet extends ProcessFormSubmission
{
    public function execute(FormSubmission $formSubmission, bool $bypassConsent = false): void
    {
        $request = $formSubmission->getPayload();

        $userId = $formSubmission->user_id;

        if (is_null($userId)) {
            logger()->info('Reunited Pet Report requires verification and approval');

            return;
        }

        if (! is_null($formSubmission->reportable)) {
            logger()->info('Already processed');

            return;
        }

        if (! in_array($formSubmission->type, [FormType::REUNITED_PET->value])) {
            logger()->info('Not a reunited pet');

            return;
        }

        if (! is_null($formSubmission->reportable)) {
            logger()->info('Already processed');

            return;
        }

        $eventId = $formSubmission->event_id;
        $reportedAt = $formSubmission->created_at;

        $lostToken = $formSubmission->fromPayload('lost_token');
        $foundToken = $formSubmission->fromPayload('found_token');
        $seenToken = $formSubmission->fromPayload('seen_token');

        logger()->info('Open to process');

        $date = $this->getDateFromRequest($request);

        $posts = [];

        $reunitedPet = ReunitedPet::updateOrCreate([
            'token' => $formSubmission->event_id,
        ], [
            'species' => $formSubmission->fromPayload('pet_species'),
            'gender' => $formSubmission->fromPayload('pet_gender'),
            'pet_name' => $formSubmission->fromPayload('pet_name'),
            'reunited_at' => $date,
            'reported_at' => $reportedAt,
            'story' => $formSubmission->fromPayload('story'),
            'source' => $formSubmission->fromPayload('source'),
            'source_detail' => $formSubmission->fromPayload('source_detail'),
            'acknowledgements' => $formSubmission->fromPayload('acknowledgements'),
            'testimonial' => $formSubmission->fromPayload('testimonial'),
            'testimonial_author' => $formSubmission->fromPayload('testimonial_author'),
            'testimonial_consent' => (bool) $formSubmission->fromPayload('testimonial_consent'),
            'links' => $formSubmission->fromPayload('links'),
        ]);

        if (! is_null($lostToken)) {
            $lostPet = LostPet::where('token', $lostToken)->first();
            if ($lostPet instanceof LostPet) {
                $lostPet->status = PostStatus::REUNITED->value;
                $lostPet->reunited_pet_id = $reunitedPet->id;
                $lostPet->reunited_at = $date;
                $lostPet->registerHeartbeat();
                $lostPet->save();
                $reunitedPet->lost()->associate($lostPet);
                $posts[] = $lostPet;

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($lostPet)
                    ->withProperties(['type' => 'info'])
                    ->log('declaró reencuentro de mascota buscada');
            }
        }

        if (! is_null($foundToken)) {
            $foundPet = FoundPet::where('token', $foundToken)->first();
            if ($foundPet instanceof FoundPet) {
                $foundPet->status = PostStatus::REUNITED->value;
                $foundPet->reunited_pet_id = $reunitedPet->id;
                $foundPet->reunited_at = $date;
                $foundPet->registerHeartbeat();
                $foundPet->save();
                $reunitedPet->found()->associate($foundPet);
                $posts[] = $foundPet;

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($foundPet)
                    ->withProperties(['type' => 'info'])
                    ->log('declaró reencuentro de mascota en tránisto');
            }
        }

        if (! is_null($seenToken)) {
            $seenPet = SeenPet::where('token', $seenToken)->first();
            if ($seenPet instanceof SeenPet) {
                $seenPet->status = PostStatus::REUNITED->value;
                $seenPet->reunited_pet_id = $reunitedPet->id;
                $seenPet->reunited_at = $date;
                $seenPet->save();
                // $reunitedPet->found()->associate($seenPet);
                $posts[] = $seenPet;

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($seenPet)
                    ->withProperties(['type' => 'info'])
                    ->log('declaró reencuentro de mascota avistada');
            }
        }

        $reunitedPet->save();

        $formSubmission->reportable()->associate($reunitedPet);

        $formSubmission->save();

        $pet = collect($posts)->map->petable->first();

        $this->bridgeTestimonial($formSubmission, $reunitedPet, $pet, $bypassConsent);

        event(new PetReunited($reunitedPet, $pet, $formSubmission->user, $posts));

        logger()->info('Processed');

    }

    public function bridgeTestimonial(FormSubmission $formSubmission, ReunitedPet $reunitedPet, ?Pet $pet, bool $bypassConsent = false): void
    {
        $message = trim((string) $reunitedPet->testimonial);

        if ($message === '') {
            return;
        }

        if (! $reunitedPet->testimonial_consent && ! $bypassConsent) {
            return;
        }

        $personName = $reunitedPet->testimonial_author
            ?: $formSubmission->fromPayload('contact_name')
            ?: $formSubmission->user?->name
            ?: 'Una familia';

        $testimonial = Testimonial::updateOrCreate([
            'reunited_pet_id' => $reunitedPet->id,
        ], [
            'person_name' => $personName,
            'pet_name' => $reunitedPet->pet_name,
            'case_number' => $pet?->id,
            'rating' => 5,
            'public_message' => $message,
            'consent' => (bool) $reunitedPet->testimonial_consent || $bypassConsent,
            'approved' => false,
            'priority' => 5,
        ]);

        activity()
            ->performedOn($testimonial)
            ->withProperties(['type' => 'success'])
            ->log('registró un testimonio desde un reencuentro');
    }
}
