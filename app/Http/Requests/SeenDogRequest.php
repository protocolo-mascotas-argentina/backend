<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class SeenDogRequest extends FormRequest
{
    use HasLinkRules;
    use HasLocationRules;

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

        return array_merge([
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'event_id' => 'required|string|min:32|max:32',
            'contact_name' => 'required|string|min:3',
            'contact_phone' => 'required_without:contact_email|confirmed|nullable|string',
            'contact_email' => 'required_without:contact_phone|confirmed|nullable|email',
            'day' => 'required|integer|min:1|max:31',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2014|max:'.date('Y'),
            'time' => 'nullable|string',
            'pet_name' => 'nullable|string|min:3',
            'pet_gender' => 'required|in:F,M,U',
            'pet_breed' => 'nullable|string',
            'pet_breed_id' => 'nullable|integer',
            'pet_is_pure_bred' => 'nullable|in:Y,N',
            'pet_age_estimate' => 'nullable|string|in:P,Y,A,M,S,U',
            'pet_coat_color_1' => 'string|required|nullable',
            'pet_coat_color_2' => 'string|nullable',
            'pet_coat_color_3' => 'string|nullable',
            'pet_eyes_color' => 'string|nullable',
            'pet_coat_length' => 'integer|nullable',
            'pet_remarks' => 'nullable|string',
            'photo-front' => 'required|file|image|mimes:jpeg,jpg,png,webp|max:10240',
            'gps_latitude' => 'nullable|numeric|between:-90,90',
            'gps_longitude' => 'nullable|numeric|between:-180,180',
        ], $locationRules, $linkRules);
    }

    public function messages()
    {
        return [
            'photo-front.required' => 'La foto del canino es necesaria.',
            'date.past' => 'La fecha de avistamiento no puede ser futura.',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @return void
     */
    public function withValidator(Validator $validator)
    {
        $validator->after(function ($validator) {
            $day = $this->input('day');
            $month = $this->input('month');
            $year = $this->input('year');

            $date = Carbon::createFromDate($year, $month, $day);

            if ($date->isFuture()) {
                $validator->errors()->add('date', 'La fecha de avistamiento no puede ser futura.');
            }
        });
    }
}
