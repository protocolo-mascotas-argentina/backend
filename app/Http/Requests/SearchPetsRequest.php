<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchPetsRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Post type and species
            'condition' => 'string|nullable|in:lost,found,seen',
            'species' => 'string|nullable',
            'pet_species' => 'string|nullable',

            // Pet identification
            'pet_name' => 'string|nullable',
            'breed_id' => 'numeric|nullable',
            'age_range' => 'string|nullable',
            'pet_gender' => 'string|nullable',
            'gender' => 'string|nullable', // Accept both gender and pet_gender

            // Physical characteristics
            'size' => 'numeric|nullable|min:1|max:5',
            'coat_length' => 'numeric|nullable|min:0|max:3',
            'coat_color_1' => 'string|nullable',
            'coat_color_2' => 'string|nullable',
            'tail_length' => 'numeric|nullable|in:0,1',
            'collar' => 'string|nullable|in:Y,N',

            // Location
            'city' => 'string|nullable',
            'state' => 'string|nullable',
            'radius' => 'numeric|nullable',
            'latitude' => 'numeric|nullable',
            'longitude' => 'numeric|nullable',

            // Tags
            'tags' => 'array|nullable',
            'tags.*' => 'numeric',

            // Date - accept both string and integer formats
            'day' => 'numeric|nullable|min:1|max:31',
            'month' => 'numeric|nullable|min:1|max:12',
            'year' => 'numeric|nullable|min:2020|max:2030',

            // Options
            'extended_mode' => 'string|nullable',
        ];
    }
}
