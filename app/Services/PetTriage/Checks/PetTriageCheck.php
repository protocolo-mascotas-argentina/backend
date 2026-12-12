<?php

namespace App\Services\PetTriage\Checks;

use App\Models\Pet;
use Illuminate\Database\Eloquent\Builder;

interface PetTriageCheck
{
    public function key(): string;

    public function label(): string;

    public function applyMissingConstraint(Builder $query): void;

    public function isMissing(Pet $pet): bool;

    /**
     * @return array<string, string|array<int, string>>
     */
    public function rules(): array;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function applyPatch(Pet $pet, array $data): array;
}
