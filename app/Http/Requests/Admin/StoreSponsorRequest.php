<?php

namespace App\Http\Requests\Admin;

use App\Models\Sponsor;
use App\Rules\SponsorDestinationUrl;
use App\Rules\SponsorWhatsAppUrl;
use App\Utils\Enums\SponsorCategory;
use App\Utils\Enums\SponsorStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSponsorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Sponsor::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'category' => ['required', Rule::in(SponsorCategory::values())],
            'description' => ['nullable', 'string', 'max:500'],
            'website_url' => ['nullable', 'string', 'max:2048', new SponsorDestinationUrl],
            'whatsapp_url' => ['nullable', 'string', 'max:2048', new SponsorWhatsAppUrl],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email', 'max:254'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'status' => ['required', Rule::in(SponsorStatus::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresá el nombre del patrocinador.',
            'category.required' => 'Elegí una categoría.',
            'contact_name.required' => 'Ingresá el nombre del contacto.',
            'contact_email.required' => 'Ingresá el email del contacto.',
            'contact_email.email' => 'Ingresá un email válido.',
        ];
    }
}
