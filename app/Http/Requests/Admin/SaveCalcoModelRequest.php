<?php

namespace App\Http\Requests\Admin;

use App\Enums\CalcoAdhesive;
use App\Enums\CalcoCut;
use App\Enums\CalcoLamination;
use App\Enums\CalcoMaterial;
use App\Enums\CalcoOrientation;
use App\Enums\CalcoShape;
use App\Models\CalcoModel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCalcoModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage calco downloads') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $model = $this->route('calcoModel');

        return [
            'slug' => ['required', 'string', 'max:80', 'alpha_dash:ascii', Rule::unique('calco_models', 'slug')->ignore($model instanceof CalcoModel ? $model->id : null)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'shape' => ['required', Rule::enum(CalcoShape::class)],
            'width_mm' => ['required', 'numeric', 'min:5', 'max:2000'],
            'height_mm' => ['required', 'numeric', 'min:5', 'max:2000'],
            'corner_radius_mm' => ['nullable', 'required_if:shape,'.CalcoShape::RoundedRectangle->value, 'numeric', 'min:0', 'max:500'],
            'bleed_mm' => ['required', 'numeric', 'min:0', 'max:20'],
            'safe_zone_mm' => ['required', 'numeric', 'min:0', 'max:50'],
            'material' => ['required', Rule::enum(CalcoMaterial::class)],
            'adhesive' => ['required', Rule::enum(CalcoAdhesive::class)],
            'lamination' => ['required', Rule::enum(CalcoLamination::class)],
            'cut' => ['required', Rule::enum(CalcoCut::class)],
            'orientation' => ['required', Rule::enum(CalcoOrientation::class)],
            'color_profile' => ['required', 'string', 'max:40'],
            'min_dpi' => ['required', 'integer', 'min:72', 'max:1200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.alpha_dash' => 'El identificador solo puede tener letras, números y guiones.',
            'slug.unique' => 'Ya hay un modelo con ese identificador.',
            'corner_radius_mm.required_if' => 'Indicá el radio de las esquinas.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $attributes = $this->validated();

        if ($attributes['shape'] !== CalcoShape::RoundedRectangle->value) {
            $attributes['corner_radius_mm'] = null;
        }

        return $attributes;
    }
}
