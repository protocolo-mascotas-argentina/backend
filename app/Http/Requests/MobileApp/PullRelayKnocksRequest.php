<?php

namespace App\Http\Requests\MobileApp;

use App\Services\MobileApp\AppCaseSignature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A phone asking for the knocks meant for it: replies to its key, and knocks
 * on its own open cases. Signed with that key over the cursor and the case ids,
 * so nobody else collects the replies sent to a key.
 */
class PullRelayKnocksRequest extends FormRequest
{
    public const int MAX_CASES = 50;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'au' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
            't' => ['required', 'integer'],
            'sig' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
            'after' => ['required', 'integer', 'min:0'],
            'cases' => ['present', 'array', 'max:'.self::MAX_CASES],
            'cases.*' => ['string', 'distinct', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $signed = app(AppCaseSignature::class)->verify(
                'relay-pull',
                (string) $this->input('au'),
                (int) $this->input('t'),
                (string) $this->input('sig'),
                [(string) (int) $this->input('after'), implode(',', $this->caseIds())],
            );

            if (! $signed) {
                $validator->errors()->add('sig', 'La firma no corresponde a este teléfono.');
            }
        });
    }

    /**
     * @return list<string>
     */
    public function caseIds(): array
    {
        return array_values(array_map('strval', (array) $this->input('cases', [])));
    }
}
