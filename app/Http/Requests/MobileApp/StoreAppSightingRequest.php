<?php

namespace App\Http\Requests\MobileApp;

use App\Services\MobileApp\AppCaseSignature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A seen case sent from the phone app: the case as the app keeps it
 * (MEIDAM-AR codes, JSON in `case`) and its photos. It becomes a quick
 * sighting, so it needs what staff need to review one: a photo (the photo
 * analysis reads it) and a place, a map point or a locality.
 *
 * Signed by the phone's key: the case JSON by its SHA-256, then each photo's
 * SHA-256, comma-separated. A phone linked to an account also sends its
 * account key (`ak`) and that key's signature over the same message (`asig`).
 */
class StoreAppSightingRequest extends FormRequest
{
    public const int MAX_PHOTOS = 5;

    private const string HEX = '/^#[0-9A-Fa-f]{6}$/';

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
            'ak' => ['nullable', 'required_with:asig', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
            'asig' => ['nullable', 'required_with:ak', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
            'case' => ['required', 'string', 'max:20000'],
            'photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.((int) config('biz.form_photos.max_size_mb') * 1024)],

            'case_data' => ['required', 'array'],
            'case_data.id' => ['required', 'string', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/'],
            'case_data.kind' => ['required', Rule::in(['S'])],
            'case_data.sp' => ['required', Rule::in(['D', 'C'])],
            'case_data.sex' => ['required', Rule::in(['M', 'F', 'U'])],
            'case_data.size' => ['nullable', 'integer', 'between:1,5'],
            'case_data.coat' => ['nullable', 'integer', 'between:0,3'],
            'case_data.pat' => ['nullable', 'string', 'max:20'],
            'case_data.colors' => ['nullable', 'array', 'max:3'],
            'case_data.colors.*' => ['string', 'regex:'.self::HEX],
            'case_data.breed' => ['nullable', 'string', 'max:80'],
            'case_data.desc' => ['nullable', 'string', 'max:2000'],
            'case_data.date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2014-01-01', 'before_or_equal:today'],
            'case_data.state' => ['nullable', 'string', 'max:100'],
            'case_data.city' => ['nullable', 'required_without:case_data.lat', 'string', 'max:100'],
            'case_data.zone' => ['nullable', 'string', 'max:100'],
            'case_data.lat' => ['nullable', 'required_with:case_data.lng', 'numeric', 'between:-56,-21'],
            'case_data.lng' => ['nullable', 'required_with:case_data.lat', 'numeric', 'between:-74,-53'],
            'case_data.neu' => ['nullable', Rule::in(['Y', 'N', 'U'])],
            'case_data.eyes' => ['nullable', 'string', 'regex:'.self::HEX],
            'case_data.eyes2' => ['nullable', 'string', 'regex:'.self::HEX],
            'case_data.tail' => ['nullable', 'integer', Rule::in([0, 1])],
            'case_data.collar' => ['nullable', Rule::in(['Y', 'N', 'U'])],
            'case_data.collarHex' => ['nullable', 'string', 'regex:'.self::HEX],
            'case_data.idtag' => ['nullable', Rule::in(['Y', 'N', 'U'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'El avistaje necesita al menos una foto.',
            'photos.min' => 'El avistaje necesita al menos una foto.',
            'photos.max' => 'Podés mandar hasta '.self::MAX_PHOTOS.' fotos.',
            'case_data.city.required_without' => 'Marcá en el mapa dónde lo viste o completá la localidad.',
            'case_data.date.before_or_equal' => 'La fecha no puede ser futura.',
            'case_data.lat.between' => 'El punto del mapa tiene que estar en Argentina.',
            'case_data.lng.between' => 'El punto del mapa tiene que estar en Argentina.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $signed = app(AppCaseSignature::class)->verify(
                'sighting',
                (string) $this->input('au'),
                (int) $this->input('t'),
                (string) $this->input('sig'),
                $this->signedFields(),
            );

            if (! $signed) {
                $validator->errors()->add('sig', 'La firma del avistaje no coincide. Revisá la hora del teléfono y volvé a intentar.');

                return;
            }

            if ($this->filled('ak') && ! app(AppCaseSignature::class)->verifyBy(
                (string) $this->input('ak'),
                'sighting',
                (string) $this->input('au'),
                (int) $this->input('t'),
                (string) $this->input('asig'),
                $this->signedFields(),
            )) {
                $validator->errors()->add('asig', 'La firma de tu cuenta no coincide. Volvé a vincular la app.');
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
        $photoHashes = array_map(
            fn (UploadedFile $photo): string => (string) hash_file('sha256', $photo->getRealPath()),
            $this->photos(),
        );

        return [hash('sha256', (string) $this->input('case')), implode(',', $photoHashes)];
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
        return (array) $this->validated('case_data');
    }

    /**
     * The case travels as one JSON string, the bytes the phone signed; it is
     * decoded beside it to be validated.
     */
    protected function prepareForValidation(): void
    {
        $decoded = json_decode((string) $this->input('case'), true);

        $this->merge(['case_data' => is_array($decoded) ? $decoded : null]);
    }
}
