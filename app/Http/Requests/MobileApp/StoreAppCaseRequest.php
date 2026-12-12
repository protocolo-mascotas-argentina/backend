<?php

namespace App\Http\Requests\MobileApp;

use App\Rules\ArgentinePhoneNumber;
use App\Rules\NotBannedEmail;
use App\Services\MobileApp\AppCaseSignature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A lost or found case sent from the phone app: the case as the app keeps
 * it (MEIDAM-AR codes, JSON in `case`), its photos, the e-mail that must be
 * confirmed and, optionally, a phone and a privacy level.
 *
 * The case must be comparable and readable: at least three photos (one is
 * rarely enough to tell two animals apart), size and at least one coat
 * colour (the engine's heaviest traits), a known sex on a lost case (its
 * family knows it), and a locality even when a map point comes with it (posts
 * are listed by locality). The app checks the same before sending
 * (mm-mobile publishProblems), so these words reach the family as they are.
 *
 * Everything is signed by the phone's key: the case JSON by its SHA-256, the
 * e-mail, the phone, the privacy level and each photo's SHA-256, in order.
 */
class StoreAppCaseRequest extends FormRequest
{
    public const int MIN_PHOTOS = 3;

    public const int MAX_PHOTOS = 6;

    /** The app's own words (mm-mobile publishProblems), so the family reads the same either way. */
    public const string FEW_PHOTOS = 'Agregá al menos '.self::MIN_PHOTOS.' fotos distintas del animal: de frente, de costado y alguna seña.';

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
        $isLost = $this->caseInput('kind') === 'L';

        return [
            'au' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/'],
            't' => ['required', 'integer'],
            'sig' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
            'case' => ['required', 'string', 'max:20000'],
            'email' => ['required', 'string', 'email', 'max:255', new NotBannedEmail('app móvil')],
            'phone' => ['nullable', 'string', 'max:32', new ArgentinePhoneNumber],
            'privacy' => ['nullable', 'integer', Rule::in([1, 2, 3])],
            'photos' => ['required', 'array', 'min:'.self::MIN_PHOTOS, 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.((int) config('biz.form_photos.max_size_mb') * 1024)],

            'case_data' => ['required', 'array'],
            'case_data.id' => ['required', 'string', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/'],
            'case_data.kind' => ['required', Rule::in(['L', 'F'])],
            'case_data.sp' => ['required', Rule::in(['D', 'C'])],
            'case_data.name' => $isLost ? ['required', 'string', 'max:60'] : ['nullable', 'string', 'max:60'],
            'case_data.sex' => ['required', Rule::in($isLost ? ['M', 'F'] : ['M', 'F', 'U'])],
            'case_data.size' => ['required', 'integer', 'between:1,5'],
            'case_data.coat' => ['nullable', 'integer', 'between:0,3'],
            'case_data.pat' => ['nullable', 'string', 'max:20'],
            'case_data.colors' => ['required', 'array', 'min:1', 'max:3'],
            'case_data.colors.*' => ['string', 'regex:'.self::HEX],
            'case_data.breed' => ['nullable', 'string', 'max:80'],
            'case_data.desc' => ['required', 'string', 'min:'.config('biz.form_story.min'), 'max:5000'],
            'case_data.date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2014-01-01', 'before_or_equal:today'],
            'case_data.state' => ['required', 'string', 'max:100'],
            'case_data.city' => ['required', 'string', 'max:100'],
            'case_data.zone' => ['nullable', 'string', 'max:100'],
            'case_data.lat' => ['nullable', 'required_with:case_data.lng', 'numeric', 'between:-56,-21'],
            'case_data.lng' => ['nullable', 'required_with:case_data.lat', 'numeric', 'between:-74,-53'],
            'case_data.neu' => ['nullable', Rule::in(['Y', 'N', 'U'])],
            'case_data.eyes' => ['nullable', 'string', 'regex:'.self::HEX],
            'case_data.eyes2' => ['nullable', 'string', 'regex:'.self::HEX],
            'case_data.tail' => ['nullable', 'integer', Rule::in([0, 1])],
            'case_data.collar' => ['nullable', Rule::in(['Y', 'N', 'U'])],
            'case_data.idtag' => ['nullable', Rule::in(['Y', 'N', 'U'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Escribí tu e-mail: te mandamos un código para confirmarlo.',
            'email.email' => 'Revisá el e-mail: parece que le falta algo.',
            'photos.required' => self::FEW_PHOTOS,
            'photos.min' => self::FEW_PHOTOS,
            'photos.max' => 'Podés mandar hasta '.self::MAX_PHOTOS.' fotos.',
            'case_data.name.required' => 'Escribí el nombre de tu mascota.',
            'case_data.sex.in' => 'Elegí si es macho o hembra: quien busca a su mascota lo sabe.',
            'case_data.size.required' => 'Elegí el tamaño y al menos un color.',
            'case_data.colors.required' => 'Elegí el tamaño y al menos un color.',
            'case_data.colors.min' => 'Elegí el tamaño y al menos un color.',
            'case_data.desc.required' => 'Contá qué pasó: es lo que leen los grupos de búsqueda.',
            'case_data.desc.min' => 'Contá un poco más, con al menos una frase (:min caracteres).',
            'case_data.date.before_or_equal' => 'La fecha no puede ser futura.',
            'case_data.state.required' => 'Elegí la provincia.',
            'case_data.city.required' => 'Completá la localidad: el sitio lista los casos por localidad.',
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
                'submit',
                (string) $this->input('au'),
                (int) $this->input('t'),
                (string) $this->input('sig'),
                $this->signedFields(),
            );

            if (! $signed) {
                $validator->errors()->add('sig', 'La firma del caso no coincide. Revisá la hora del teléfono y volvé a intentar.');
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

        return [
            hash('sha256', (string) $this->input('case')),
            (string) $this->input('email'),
            (string) ($this->input('phone') ?? ''),
            (string) ($this->input('privacy') ?? ''),
            implode(',', $photoHashes),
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
        return (array) $this->validated('case_data');
    }

    public function email(): string
    {
        return mb_strtolower(trim((string) $this->validated('email')));
    }

    private function caseInput(string $key): mixed
    {
        $case = $this->input('case_data');

        return is_array($case) ? ($case[$key] ?? null) : null;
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
