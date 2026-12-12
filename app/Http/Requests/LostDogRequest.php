<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class LostDogRequest extends FormRequest
{
    use HasAccessoriesRules;
    use HasAccountContactEmail;
    use HasFreePostRules;
    use HasLinkRules;
    use HasLocationRules;
    use HasStagedPhotoRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $locationRules = $this->locationRules();
        $linkRules = $this->linkRules();
        $accessoriesRules = $this->accessoriesRules(required: true);

        return array_merge([
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'event_id' => 'required|string|min:32|max:32',
            'contact_name' => 'required|string|min:3',
            'contact_phone' => 'required|confirmed|nullable|string',
            'contact_email' => 'required|confirmed|nullable|email',
            'contact_instagram' => 'string|nullable',
            'day' => 'required|integer|min:1|max:31',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2014|max:'.date('Y'),
            'time' => 'nullable|string',
            'pet_name' => 'required|min:3',
            'pet_gender' => 'required|in:F,M',
            'pet_neutered' => 'nullable|in:Y,N',
            'pet_breed' => 'nullable|string',
            'pet_breed_id' => 'nullable|integer',
            'pet_is_pure_bred' => 'nullable|in:Y,N',
            'pet_age_estimate' => 'required_without:pet_age|nullable|string|in:P,Y,A,M,S',
            'pet_coat_color_1' => 'string|nullable',
            'pet_coat_color_2' => 'string|nullable',
            'pet_coat_color_3' => 'string|nullable',
            'pet_eyes_color' => 'string|nullable',
            'pet_coat_length' => 'integer|nullable',
            'pet_remarks' => 'nullable|string',
            'storytelling' => 'required|string|min:'.config('biz.form_story.min'),
            'uploaded_photos' => 'required|array|min:'.config('biz.form_photos.min').'|max:'.config('biz.form_photos.max'),
            'uploaded_photos.*' => ['required', 'string', 'distinct', 'regex:/^photo_[a-f0-9]{32}\.jpg$/'],
            'background_id' => 'nullable|integer',
        ], $locationRules, $linkRules, $accessoriesRules);
    }

    public function messages()
    {
        return array_merge([
            'storytelling.required' => 'Contanos qué pasó: es lo que leen los grupos de búsqueda.',
            'storytelling.min' => 'Contá un poco más, con al menos una frase (:min caracteres).',
            'uploaded_photos.required' => 'Subí al menos '.config('biz.form_photos.min').' fotos del canino.',
            'uploaded_photos.min' => 'Subí al menos '.config('biz.form_photos.min').' fotos del canino.',
            'uploaded_photos.max' => 'Podés subir hasta '.config('biz.form_photos.max').' fotos.',
            'uploaded_photos.*.regex' => 'Una de las fotos no es válida. Volvé a subirla.',
            'uploaded_photos.*.distinct' => 'Subiste la misma foto más de una vez. Cada foto tiene que ser distinta.',
            'date.past' => 'La fecha de extravío no puede ser futura.',
        ], $this->accessoriesMessages());
    }

    /**
     * Configure the validator instance.
     *
     * @return void
     */
    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {
            $this->validateFreePostAllowance($validator);

            $day = $this->input('day');
            $month = $this->input('month');
            $year = $this->input('year');

            $date = Carbon::createFromDate($year, $month, $day);

            if ($date->isFuture()) {
                $validator->errors()->add('date', 'La fecha de extravío no puede ser futura.');
            }

            $this->validateStagedPhotos($validator);
        });
    }
}
