<?php

namespace App\Http\Requests\MobileApp;

use App\Enums\AppReportReason;
use App\Services\MobileApp\AppCaseSignature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A phone reporting a case it received: the case as the reporter saw it
 * (JSON in `case`, with its author key and version) and its small photos,
 * sent only to the site so staff can judge it. Signed by the reporter's
 * phone key: the case JSON's SHA-256, each photo's SHA-256 comma-separated,
 * the reason and the note's SHA-256.
 */
class StoreAppReportRequest extends FormRequest
{
    public const int MAX_PHOTOS = 6;

    public const int MAX_PHOTO_KB = 300;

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
            'reason' => ['required', Rule::enum(AppReportReason::class)],
            'note' => ['nullable', 'string', 'max:1000'],
            'case' => ['required', 'string', 'max:20000'],
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.self::MAX_PHOTO_KB],

            'case_data' => ['required', 'array'],
            'case_data.id' => ['required', 'string', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/'],
            'case_data.au' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/', 'different:au'],
            'case_data.v' => ['required', 'integer', 'min:0'],
            'case_data.kind' => ['required', Rule::in(['L', 'F', 'S'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'case_data.au.different' => 'No podés denunciar tus propios casos.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $signed = app(AppCaseSignature::class)->verify(
                'report',
                (string) $this->input('au'),
                (int) $this->input('t'),
                (string) $this->input('sig'),
                $this->signedFields(),
            );

            if (! $signed) {
                $validator->errors()->add('sig', 'La firma de la denuncia no coincide. Revisá la hora del teléfono y volvé a intentar.');
            }
        });
    }

    /**
     * What the phone signed after the time, in order.
     *
     * @return list<string>
     */
    public function signedFields(): array
    {
        $photoHashes = array_map(fn (UploadedFile $photo): string => (string) hash_file('sha256', $photo->getRealPath()), $this->photos());

        return [
            hash('sha256', (string) $this->input('case')),
            implode(',', $photoHashes),
            (string) $this->input('reason'),
            hash('sha256', (string) $this->input('note', '')),
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function photos(): array
    {
        return array_values(array_filter((array) $this->file('photos', []), fn ($file) => $file instanceof UploadedFile));
    }

    /**
     * @return array<string, mixed>
     */
    public function caseData(): array
    {
        $decoded = json_decode((string) $this->input('case'), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function prepareForValidation(): void
    {
        $decoded = json_decode((string) $this->input('case'), true);

        $this->merge(['case_data' => is_array($decoded) ? $decoded : null]);
    }
}
