<?php

namespace App\Http\Requests\Admin;

use App\Models\SponsorContract;
use App\Models\Zone;
use App\Services\Sponsors\PlacementCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class StoreSponsorContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SponsorContract::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $catalog = app(PlacementCatalog::class);

        return [
            'reference' => [
                'required', 'string', 'max:60',
                Rule::unique('sponsor_contracts', 'reference')->ignore($this->route('contract')),
            ],
            'package_code' => ['required', 'string', 'max:50', Rule::in(array_keys($catalog->packages()))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'currency' => ['nullable', 'string', 'size:3'],
            'agreed_amount' => ['nullable', 'numeric', 'min:0'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'overlap_reason' => ['nullable', 'string', 'max:500'],
            'zones' => ['required', 'array', 'min:1'],
            'zones.*' => [Rule::exists('zones', 'id')->where('is_active', true)],
            'placements' => ['required', 'array', 'min:1'],
            'placements.*' => [Rule::in($catalog->codes())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_at.after' => __('sponsors.validation.invalid_date_range'),
            'zones.required' => __('sponsors.validation.zone_required'),
            'placements.required' => __('sponsors.validation.placement_required'),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function zoneIds(): array
    {
        return array_map('intval', $this->input('zones', []));
    }

    /**
     * @return array<int, string>
     */
    public function placementCodes(): array
    {
        return array_values($this->input('placements', []));
    }

    /**
     * Zone objects are resolved once so callers do not re-query per id.
     *
     * @return Collection<int, Zone>
     */
    public function zones(): Collection
    {
        return Zone::query()->whereIn('id', $this->zoneIds())->get();
    }
}
