<?php

namespace App\Http\Requests;

use App\Enums\PosterTemplate;
use App\Models\Pet;
use App\Utils\Enums\Gender;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePosterImageRequest extends FormRequest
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
        $rules = [
            'template' => ['required', Rule::enum(PosterTemplate::class)],
            'photos' => ['required', 'array', 'min:1', 'max:3'],
            'photos.*' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
            'name' => ['nullable', 'string', 'max:60', 'required_if:template,'.PosterTemplate::Lost->value],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'zone' => ['nullable', 'string', 'max:80'],
            'province' => ['nullable', 'string', Rule::in(array_values(config('biz.geo.states', [])))],
            'date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:40'],
            'instagram' => ['nullable', 'string', 'max:80'],
            'mmn' => ['nullable', 'integer', 'min:1', 'exists:pets,id'],
            'focus_x' => ['nullable', 'array'],
            'focus_y' => ['nullable', 'array'],
            'focus_x.*' => ['nullable', 'numeric', 'between:0,1'],
            'focus_y.*' => ['nullable', 'numeric', 'between:0,1'],
            'ai_score' => ['nullable', 'numeric', 'between:0,10'],
            'reward' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:200'],
        ];

        if (config('recaptcha.enabled')) {
            $rules['g-recaptcha-response'] = 'required|captcha';
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Subí una foto.',
            'photos.max' => 'Podés subir hasta 3 fotos.',
            'photos.*.image' => 'Solo se aceptan imágenes (JPG, PNG, WebP).',
            'photos.*.max' => 'Cada foto debe pesar menos de 10 MB.',
            'template.required' => 'Elegí un tipo de póster.',
            'name.required_if' => 'Para "BUSCAMOS A" necesitamos el nombre de la mascota.',
            'mmn.exists' => 'El MMN ingresado no corresponde a ningún caso.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $mmn = $this->input('mmn');
            if ($mmn === null || $mmn === '') {
                return;
            }

            $name = trim((string) $this->input('name', ''));
            if ($name === '') {
                $validator->errors()->add('name', 'Si ingresás MMN, también tenés que ingresar el nombre de la mascota.');

                return;
            }

            $pet = Pet::query()->find((int) $mmn);
            if (! $pet) {
                return;
            }

            if (mb_strtolower(trim((string) $pet->name)) !== mb_strtolower($name)) {
                $validator->errors()->add('mmn', 'El MMN no coincide con el nombre de mascota ingresado.');
            }
        });
    }
}
