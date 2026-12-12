<?php

namespace App\Http\Requests;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ReunitedDogRequest extends FormRequest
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
        return [
            'g-recaptcha-response' => config('recaptcha.enabled') ? 'required|captcha' : '',
            'event_id' => 'required|string|min:32|max:32',
            'lost_token' => 'required_without_all:found_token,seen_token|nullable|string|min:32|max:32',
            'found_token' => 'required_without_all:lost_token,seen_token|nullable|string|min:32|max:32',
            'seen_token' => 'required_without_all:lost_token,found_token|nullable|string|min:32|max:32',
            'contact_name' => 'required|string|min:3',
            'contact_phone' => 'required_without:contact_email|confirmed|nullable|string',
            'contact_email' => 'required_without:contact_phone|confirmed|nullable|email',
            'day' => 'required|integer|min:1|max:31',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2014|max:'.date('Y'),
            'time' => 'nullable|string',
            'pet_name' => 'required_with:lost_token|nullable|string|min:3',
            'pet_gender' => 'required|in:F,M',
            'photo-front' => 'required|file|image|mimes:jpeg,jpg,png,webp|max:10240',
            'links' => 'nullable|string',
        ];
    }

    public function messages()
    {
        return [
            'photo-front.required' => 'La foto de frente del canino es necesaria.',
            'date.past' => 'La fecha de reunión no puede ser futura.',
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
                $validator->errors()->add('date', 'La fecha de extravío no puede ser futura.');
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
