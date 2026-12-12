<?php

namespace App\Http\Requests\Admin;

use App\Models\SponsorCreative;
use App\Rules\SponsorDestinationUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSponsorCreativeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SponsorCreative::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $logoRules = ['image', 'mimes:'.implode(',', config('sponsors.creative.logo_mimes')), 'max:'.config('sponsors.creative.logo_max_kilobytes'), 'dimensions:min_width=200,min_height=100'];

        return [
            'name' => ['required', 'string', 'max:100'],
            'message' => [
                'required', 'string',
                'min:'.config('sponsors.creative.message_min'),
                'max:'.config('sponsors.creative.message_max'),
            ],
            'destination_url' => ['required', 'string', 'max:2048', new SponsorDestinationUrl],
            'logo' => array_merge([$this->logoRequirement()], $logoRules),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.max' => __('sponsors.validation.message_max', ['max' => config('sponsors.creative.message_max')]),
            'destination_url.required' => __('sponsors.validation.secure_url_required'),
            'logo.required' => 'Subí el logo del patrocinador.',
            'logo.max' => 'El logo no puede superar 1 MB.',
        ];
    }

    private function logoRequirement(): string
    {
        $creative = $this->route('creative');

        return $creative?->logo_path ? 'nullable' : 'required';
    }
}
