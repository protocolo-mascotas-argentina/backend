<?php

namespace App\Services\PetTriage\Checks;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Builder;

class MissingCoatLengthCheck implements PetTriageCheck
{
    public function key(): string
    {
        return 'coat_length';
    }

    public function label(): string
    {
        return 'Largo del pelaje';
    }

    public function applyMissingConstraint(Builder $query): void
    {
        $query->whereNull('coat_length');
    }

    public function isMissing(Pet $pet): bool
    {
        return is_null($pet->coat_length);
    }

    public function rules(): array
    {
        return [
            'coat_length' => ['required', 'integer', 'in:0,1,2,3'],
        ];
    }

    public function applyPatch(Pet $pet, array $data): array
    {
        $newValue = (int) $data['coat_length'];
        $oldValue = $pet->coat_length;

        if ($oldValue === $newValue) {
            return [];
        }

        $pet->coat_length = $newValue;

        return [
            'coat_length' => [
                'old' => $oldValue,
                'new' => $newValue,
            ],
        ];
    }
}
