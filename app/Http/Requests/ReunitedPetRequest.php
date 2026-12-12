<?php

namespace App\Http\Requests;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ReunitedPetRequest extends FormRequest
{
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
        $contactNameRule = 'string|min:3';
        $contactPhoneRule = 'confirmed|nullable|string';
        $contactEmailRule = 'confirmed|nullable|email';

        // If the user is a guest, make the contact fields required
        if ($this->user() === null) {
            $contactNameRule = 'required|'.$contactNameRule;
            $contactPhoneRule = 'required_without:contact_email|'.$contactPhoneRule;
            $contactEmailRule = 'required_without:contact_phone|'.$contactEmailRule;
        }

        return [
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'event_id' => 'required|string|min:32|max:32',
            'contact_name' => $contactNameRule,
            'contact_phone' => $contactPhoneRule,
            'contact_email' => $contactEmailRule,
            'day' => 'required|integer|min:1|max:31',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2014|max:'.date('Y'),
            'links' => 'nullable|string',
            'story' => 'required|string|min:60',
            'source' => 'nullable|string|in:'.implode(',', array_keys(config('biz.reunited.sources', []))),
            'source_detail' => 'nullable|string|max:500',
            'acknowledgements' => 'nullable|string|max:1000',
            'testimonial' => 'nullable|string|max:2000',
            'testimonial_author' => 'nullable|string|max:120',
            'testimonial_consent' => 'nullable|boolean',
        ];
    }

    public function messages()
    {
        return [
            'date.past' => 'La fecha de reencuentro no puede ser futura.',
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
                $validator->errors()->add('date', 'La fecha de reencuentro no puede ser futura.');
            }

            $lostToken = $this->input('lost_token');
            $foundToken = $this->input('found_token');
            $seenToken = $this->input('seen_token');

            if (! is_null($lostToken)) {
                $lostPet = LostPet::where('token', $lostToken)->first();
                if (is_null($lostPet)) {
                    $validator->errors()->add('lost_token', 'Código inexistente');
                }
            }
            if (! is_null($foundToken)) {
                $foundPet = FoundPet::where('token', $foundToken)->first();
                if (is_null($foundPet)) {
                    $validator->errors()->add('found_token', 'Código inexistente');
                }
            }
            if (! is_null($seenToken)) {
                $seenPet = SeenPet::where('token', $seenToken)->first();
                if (is_null($seenPet)) {
                    $validator->errors()->add('seen_token', 'Código inexistente');
                }
            }
        });
    }
}
