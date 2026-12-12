<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PetSearchRequest extends FormRequest
{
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
            'type' => ['sometimes', 'string', 'in:lost,found,seen'],
            'species' => ['sometimes', 'string', 'in:dog,cat'],
            'gender' => ['sometimes', 'string', 'in:M,F,U,m,f,u'],
            'province' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:100'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
            'lat' => ['sometimes', 'numeric', 'between:-90,90', 'required_with:lng,radius_km'],
            'lng' => ['sometimes', 'numeric', 'between:-180,180', 'required_with:lat,radius_km'],
            'radius_km' => ['sometimes', 'numeric', 'min:0', 'max:500', 'required_with:lat,lng'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'El tipo debe ser: lost, found o seen.',
            'species.in' => 'La especie debe ser: dog o cat.',
            'gender.in' => 'El género debe ser: M, F o U.',
            'radius_km.max' => 'El radio máximo es 500 km.',
            'per_page.max' => 'El máximo de resultados por página es 50.',
        ];
    }

    /**
     * @return array{type?:string,species?:string,province?:string,city?:string,gender?:string,date_from?:string,date_to?:string,lat?:float,lng?:float,radius_km?:float,page?:int,per_page?:int}
     */
    public function filters(): array
    {
        return $this->validated();
    }
}
