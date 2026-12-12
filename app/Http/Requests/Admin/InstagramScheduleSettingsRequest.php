<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InstagramScheduleSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('system') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $slots = preg_split('/[\s,;]+/', (string) $this->input('slots', '')) ?: [];

        $this->merge(['slot_list' => array_values(array_filter(array_map('trim', $slots), fn (string $slot): bool => $slot !== ''))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['nullable', 'boolean'],
            'paused' => ['nullable', 'boolean'],
            'slots' => ['required', 'string', 'max:200'],
            'slot_list' => ['required', 'array', 'min:1', 'max:12'],
            'slot_list.*' => ['required', 'date_format:H:i', 'distinct'],
            'daily_cap' => ['required', 'integer', 'min:1', 'max:20'],
            'min_gap_minutes' => ['required', 'integer', 'min:0', 'max:720'],
            'auto_queue_found' => ['nullable', 'boolean'],
            'auto_queue_lost' => ['nullable', 'boolean'],
            'found_delay_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'found_daily_cap' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * Posting times, in order.
     *
     * @return list<string>
     */
    public function slots(): array
    {
        $slots = array_values(array_unique((array) $this->validated('slot_list')));
        sort($slots);

        return $slots;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slot_list.required' => 'Indicá al menos un horario.',
            'slot_list.min' => 'Indicá al menos un horario.',
            'slot_list.*.date_format' => 'Los horarios van como HH:MM, por ejemplo 10:00, 14:30.',
            'slot_list.*.distinct' => 'Hay un horario repetido.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'daily_cap' => 'publicaciones por día',
            'min_gap_minutes' => 'minutos entre publicaciones',
            'found_delay_minutes' => 'minutos de espera para encontrados',
            'found_daily_cap' => 'encontrados por día',
            'slots' => 'horarios',
        ];
    }
}
