<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Models\PetCredential;
use App\Utils\Enums\FormType;
use Illuminate\Http\JsonResponse;

class SubmissionStatusController extends Controller
{
    public function checkStatus(FormSubmission $formSubmission): JsonResponse
    {
        if (in_array($formSubmission->type, [FormType::CREDENTIAL_DOG->value, FormType::CREDENTIAL_CAT->value])) {
            $petCredential = PetCredential::where('token', $formSubmission->event_id)->first();

            if (is_null($petCredential)) {
                return response()->json([
                    'status' => 'processing',
                ]);
            }

            return response()->json([
                'status' => 'ready',
                'pet_id' => $petCredential->id,
                'pet_url' => route('pet.credential', $petCredential->id),
            ]);
        }

        $petId = $formSubmission->getPetId();

        if (is_null($petId)) {
            return response()->json([
                'status' => 'processing',
            ]);
        }

        return response()->json([
            'status' => 'ready',
            'pet_id' => $petId,
            'pet_url' => route('pet.profile', $petId),
        ]);
    }
}
