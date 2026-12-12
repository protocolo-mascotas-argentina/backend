<?php

namespace App\Http\Requests\Seguimiento;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class UpdatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pets' => ['nullable', 'string'],
            'since' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<int, int>
     */
    public function petIds(): array
    {
        $raw = (string) $this->input('pets', '');

        $ids = collect(explode(',', $raw))
            ->map(fn ($v) => trim($v))
            ->filter(fn ($v) => $v !== '' && ctype_digit($v))
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->take(20)
            ->values()
            ->all();

        return $ids;
    }

    public function since(): ?Carbon
    {
        $since = $this->input('since');
        if (! $since) {
            return null;
        }

        try {
            return Carbon::parse($since);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
