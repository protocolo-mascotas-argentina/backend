<?php

namespace App\Services\Process;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Models\SeenPet;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;

class ProcessReunitedDog extends ProcessFormSubmission
{
    public function execute(FormSubmission $formSubmission): void
    {
        $request = $formSubmission->getPayload();

        if (! is_null($formSubmission->reportable)) {
            logger()->info('Already processed');

            return;
        }

        if (! in_array($formSubmission->type, [FormType::REUNITED_DOG->value])) {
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

        $reunitedPet = ReunitedPet::updateOrCreate([
            'token' => $formSubmission->event_id,
        ], [
            'species' => $formSubmission->fromPayload('pet_species') ?? Species::DOG->value,
            'gender' => $formSubmission->fromPayload('pet_gender'),
            'pet_name' => $formSubmission->fromPayload('pet_name'),
            'reunited_at' => $date,
            'reported_at' => $reportedAt,
            'story' => $formSubmission->fromPayload('story'),
            'links' => $formSubmission->fromPayload('links'),
        ]);

        if (! is_null($lostToken)) {
            $lostPet = LostPet::where('token', $lostToken)->first();
            if ($lostPet instanceof LostPet) {
                $lostPet->status = PostStatus::REUNITED->value;
                $lostPet->save();
                $reunitedPet->lost()->associate($lostPet);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($lostPet)
                    ->withProperties(['type' => 'info'])
                    ->log('declaró reencuentro de canino buscado');
            }
        }

        if (! is_null($foundToken)) {
            $foundPet = FoundPet::where('token', $foundToken)->first();
            if ($foundPet instanceof FoundPet) {
                $foundPet->status = PostStatus::REUNITED->value;
                $foundPet->save();
                $reunitedPet->found()->associate($foundPet);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($foundPet)
                    ->withProperties(['type' => 'info'])
                    ->log('declaró reencuentro de canino en tránsito');
            }
        }

        if (! is_null($seenToken)) {
            $seenPet = SeenPet::where('token', $seenToken)->first();
            if ($seenPet instanceof SeenPet) {
                $seenPet->status = PostStatus::REUNITED->value;
                $seenPet->save();
                // $reunitedPet->found()->associate($seenPet);

                activity()
                    ->causedBy(auth()->user())
                    ->performedOn($seenPet)
                    ->withProperties(['type' => 'info'])
                    ->log('declaró reencuentro de canino avistado');
            }
        }

        $reunitedPet->save();

        $formSubmission->reportable()->associate($reunitedPet);

        $formSubmission->save();

        logger()->info('Processed');

    }
}
