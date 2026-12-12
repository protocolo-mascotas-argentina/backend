<?php

namespace App\Http\Requests;

use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\EarType;
use App\Utils\Enums\TailType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CredentialRequest extends FormRequest
{
    use HasAccessoriesRules;
    use HasLocationRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge([
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'event_id' => 'required|string|min:32|max:32',
            'pet_id' => 'nullable|integer|exists:pets,id',
            'exposure' => ['nullable', 'string', Rule::enum(CredentialExposure::class)],
            'direct_access' => 'nullable|boolean',
            'contact_name' => 'required|string|min:3',
            'contact_phone' => 'required|confirmed|nullable|string',
            'contact_email' => 'required|confirmed|nullable|email',
            'contact_instagram' => 'string|nullable',
            'day' => 'required|integer|min:1|max:31',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:1990|max:'.date('Y'),
            'pet_name' => 'required|min:3',
            'pet_gender' => 'required|in:F,M',
            'pet_neutered' => 'nullable|in:Y,N',
            'pet_breed' => 'nullable|string',
            'pet_breed_id' => 'nullable|integer',
            'pet_is_pure_bred' => 'nullable|in:Y,N',
            'pet_age' => 'nullable|integer',
            'pet_age_unit' => 'nullable|in:Y,M',
            'pet_age_estimate' => 'required_without:pet_age|nullable|string|in:P,Y,A,M,S',
            'pet_coat_color_1' => 'string|required|nullable',
            'pet_coat_color_2' => 'string|nullable',
            'pet_coat_color_3' => 'string|nullable',
            'pet_eyes_color' => 'string|nullable',
            'pet_coat_length' => 'integer|nullable',
            'pet_coat_pattern' => ['nullable', Rule::enum(CoatPattern::class)],
            'pet_ear_type' => ['nullable', Rule::enum(EarType::class)],
            'pet_eyes_color_2' => 'string|nullable',
            'pet_tail_length' => 'integer|nullable',
            'pet_tail_type' => ['nullable', Rule::enum(TailType::class)],
            'pet_tail_notes' => 'nullable|string|max:255',
            'pet_weight_kg' => 'nullable|numeric|min:0.1|max:200',
            'pet_height_cm' => 'nullable|integer|min:5|max:200',
            'pet_date_of_birth' => 'nullable|date|before_or_equal:today',
            'pet_remarks' => 'nullable|string',
            'microchip_id' => ['nullable', 'string', 'max:191', Rule::unique('pet_credentials', 'microchip_id')],
            'microchip_provider' => 'nullable|string',
            'microchip_registered_at' => 'nullable|date',
            'tattoo_code' => 'nullable|string|max:191',
            'sterilized_at' => 'nullable|date|before_or_equal:today',
            'sterilized_by' => 'nullable|string|max:191',
            'health_book_number' => 'nullable|string|max:191',
            'rabies_vaccinated_at' => 'nullable|date|before_or_equal:today',
            'personality_notes' => 'nullable|string',
            'health_notes' => 'nullable|string',
            'description' => 'nullable|string',
            'additional_notes' => 'nullable|string',
            'story' => 'nullable|string',
            'card_type' => 'required|string|in:P,S',
            'acquisition_type' => 'required|string|in:A,B,R,T,P,O',
            'uploaded_photos' => [
                'required',
                'array',
                'min:'.config('biz.credential.photos.min'),
                'max:'.config('biz.credential.photos.max'),
            ],
            'uploaded_photos.*' => ['required', 'string', 'regex:/^photo_[a-f0-9]{32}\.jpg$/'],
            'uploaded_photo_roles' => 'nullable|array',
            'uploaded_photo_roles.*' => ['nullable', 'string', Rule::in(array_keys((array) config('biz.pet_photo_angles', [])))],
            'background_id' => 'nullable|integer',
        ], $this->locationRules(), $this->accessoriesRules());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge([
            'microchip_id.unique' => 'Ese número de microchip ya tiene un IDM emitido. Si es tu mascota, escribinos y lo resolvemos.',
            'uploaded_photos.required' => 'Subí al menos '.config('biz.credential.photos.min').' fotos: la credencial vale por lo bien que describe a tu mascota.',
            'uploaded_photos.min' => 'Subí al menos '.config('biz.credential.photos.min').' fotos: la credencial vale por lo bien que describe a tu mascota.',
            'pet_date_of_birth.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
            'uploaded_photos.max' => 'Podés subir hasta '.config('biz.credential.photos.max').' fotos.',
            'uploaded_photos.*.regex' => 'Una de las fotos no es válida. Volvé a subirla.',
            'date.past' => 'La fecha no puede ser futura.',
        ], $this->accessoriesMessages());
    }

    /**
     * Photo angles are metadata, not data the family typed: a stale tab or an
     * unknown slot should never cost someone a paid submission. Anything the
     * site does not recognise is dropped before validation runs.
     */
    protected function prepareForValidation(): void
    {
        $roles = $this->input('uploaded_photo_roles');

        if (! is_array($roles)) {
            return;
        }

        $known = array_keys((array) config('biz.pet_photo_angles', []));

        $this->merge([
            'uploaded_photo_roles' => array_filter(
                $roles,
                fn ($angle): bool => is_string($angle) && in_array($angle, $known, true)
            ),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $date = Carbon::createFromDate(
                $this->integer('year'),
                $this->integer('month'),
                $this->integer('day'),
            );

            if ($date->isFuture()) {
                $validator->errors()->add('date', 'La fecha no puede ser futura.');
            }
        });
    }
}
