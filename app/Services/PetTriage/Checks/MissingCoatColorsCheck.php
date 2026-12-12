<?php

namespace App\Services\PetTriage\Checks;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Builder;

class MissingCoatColorsCheck implements PetTriageCheck
{
    public function key(): string
    {
        return 'coat_colors';
    }

    public function label(): string
    {
        return 'Colores de pelaje';
    }

    public function applyMissingConstraint(Builder $query): void
    {
        $query->whereNull('coat_color_1');
    }

    public function isMissing(Pet $pet): bool
    {
        return is_null($pet->coat_color_1);
    }

    public function rules(): array
    {
        return [
            'coat_color_1' => ['required', 'string', 'size:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'coat_color_2' => ['required', 'string', 'size:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'coat_color_3' => ['required', 'string', 'size:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function applyPatch(Pet $pet, array $data): array
    {
        $changes = [];

        foreach (['coat_color_1', 'coat_color_2', 'coat_color_3'] as $field) {
            $newValue = strtoupper((string) $data[$field]);
            $oldValue = $pet->{$field};

            if ($oldValue === $newValue) {
                continue;
            }

            $pet->{$field} = $newValue;
            $changes[$field] = [
                'old' => $oldValue,
                'new' => $newValue,
            ];
        }

        return $changes;
    }
}
