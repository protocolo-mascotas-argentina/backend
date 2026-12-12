<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\Request;

class LostPetWebhookController
{
    public function create(Request $request)
    {
        abort_unless($this->typeformSignatureMatches($request), 403);

        $answers = collect($request->input('form_response.answers'))
            ->keyBy('field.ref')
            ->transform(function ($answer) {
                return $answer[$answer['type']];
            });

        $answers->get('email');

        logger()->info('TEST: ', ['answers' => $answers]);

        return response()->json(['success']);
    }

    protected function typeformSignatureMatches(Request $request)
    {
        $body = $request->getContent();

        $providedSignature = $request->header('Typeform-Signature');

        $secret = config('services.typeform.secret');
        $hashedPayload = hash_hmac('sha256', $body, $secret, true);
        $base64encoded = 'sha256='.base64_encode($hashedPayload);

        return hash_equals($base64encoded, $providedSignature);
    }
}
