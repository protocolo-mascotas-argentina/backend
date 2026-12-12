<?php

namespace App\Http\Requests\MobileApp;

use App\Models\AppCaseSubmission;
use App\Services\MobileApp\AppCaseSignature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The phone saying its family still searches (lost) or still keeps the
 * animal (found): signed by the key that sent the case, over the case id.
 */
class HeartbeatAppCaseRequest extends FormRequest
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
                    'heartbeat',
                    $authorKey,
                    (int) $this->input('t'),
                    (string) $this->input('sig'),
                    [$submission->case_id],
                );

            if (! $signed) {
                $validator->errors()->add('sig', 'Sólo el teléfono que publicó el caso puede confirmarlo.');
            }
        });
    }

    public function submission(): ?AppCaseSubmission
    {
        return $this->submission ??= AppCaseSubmission::findByToken((string) $this->route('token'));
    }
}
