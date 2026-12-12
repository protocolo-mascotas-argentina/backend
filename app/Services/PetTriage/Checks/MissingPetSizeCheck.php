<?php

namespace App\Services\PetTriage\Checks;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Builder;

class MissingPetSizeCheck implements PetTriageCheck
{
    public function key(): string
    {
        return 'size';
    }

    public function label(): string
    {
        return 'Tamaño';
    }

    public function applyMissingConstraint(Builder $query): void
    {
        $query->whereNull('size');
    }

    public function isMissing(Pet $pet): bool
    {
        return is_null($pet->size);
    }

    public function rules(): array
    {
        return [
            'size' => ['required', 'integer', 'in:1,2,3,4,5'],
        ];
    }

    public function applyPatch(Pet $pet, array $data): array
    {
        $newValue = (int) $data['size'];
        $oldValue = $pet->size;

        if ($oldValue === $newValue) {
            return [];
        }

        $pet->size = $newValue;

        return [
            'size' => [
                'old' => $oldValue,
                'new' => $newValue,
            ],
        ];
    }
}
