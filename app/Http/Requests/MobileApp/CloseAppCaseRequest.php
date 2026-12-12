<?php

namespace App\Http\Requests\MobileApp;

use App\Models\AppCaseSubmission;
use App\Services\MobileApp\AppCaseClosing;
use App\Services\MobileApp\AppCaseSignature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The phone closing its case: signed by the key that sent it, over the case
 * id and the new status.
 */
class CloseAppCaseRequest extends FormRequest
{
    private ?AppCaseSubmission $submission = null;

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
            'status' => ['required', Rule::in([AppCaseClosing::REUNITED, AppCaseClosing::DESISTED])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $submission = $this->submission();

            if ($validator->errors()->isNotEmpty() || $submission === null) {
                return;
            }

            $authorKey = (string) $this->input('au');

            $signed = hash_equals($submission->author_key, $authorKey)
                && app(AppCaseSignature::class)->verify(
                    'close',
                    $authorKey,
                    (int) $this->input('t'),
                    (string) $this->input('sig'),
                    [$submission->case_id, (string) $this->input('status')],
                );

            if (! $signed) {
                $validator->errors()->add('sig', 'Sólo el teléfono que publicó el caso puede cerrarlo.');
            }
        });
    }

    public function submission(): ?AppCaseSubmission
    {
        return $this->submission ??= AppCaseSubmission::findByToken((string) $this->route('token'));
    }
}
