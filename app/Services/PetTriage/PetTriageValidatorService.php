<?php

namespace App\Services\PetTriage;

use App\Models\Pet;
use App\Services\PetTriage\Checks\MissingCoatColorsCheck;
use App\Services\PetTriage\Checks\MissingCoatLengthCheck;
use App\Services\PetTriage\Checks\MissingPetSizeCheck;
use App\Services\PetTriage\Checks\PetTriageCheck;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class PetTriageValidatorService
{
    /**
     * @var array<string, PetTriageCheck>
     */
    private array $checks;

    public function __construct()
    {
        $instances = [
            app(MissingCoatColorsCheck::class),
            app(MissingPetSizeCheck::class),
            app(MissingCoatLengthCheck::class),
        ];

        $this->checks = collect($instances)
            ->keyBy(fn (PetTriageCheck $check): string => $check->key())
            ->all();
    }

    /**
     * @return array<string, PetTriageCheck>
     */
    public function allChecks(): array
    {
        return $this->checks;
    }

    public function applyAnyMissingConstraint(Builder $query): Builder
    {
        $checks = array_values($this->checks);

        return $query->where(function (Builder $missingQuery) use ($checks): void {
            foreach ($checks as $index => $check) {
                if ($index === 0) {
                    $missingQuery->where(function (Builder $innerQuery) use ($check): void {
                        $check->applyMissingConstraint($innerQuery);
                    });

                    continue;
                }

                $missingQuery->orWhere(function (Builder $innerQuery) use ($check): void {
                    $check->applyMissingConstraint($innerQuery);
                });
            }
        });
    }

    /**
     * @return array<int, string>
     */
    public function missingChecksForPet(Pet $pet): array
    {
        return collect($this->checks)
            ->filter(fn (PetTriageCheck $check): bool => $check->isMissing($pet))
            ->map(fn (PetTriageCheck $check): string => $check->key())
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{changes: array<string, array{old: mixed, new: mixed}>, pending_checks: array<int, string>}
     */
    public function patch(Pet $pet, string $checkKey, array $payload): array
    {
        $check = $this->checks[$checkKey] ?? null;

        if ($check === null) {
            throw new InvalidArgumentException('Chequeo de triage no reconocido.');
        }

        $validated = Validator::make($payload, $check->rules())->validate();
        $changes = $check->applyPatch($pet, $validated);

        if (! empty($changes)) {
            $pet->save();
        }

        return [
            'changes' => $changes,
            'pending_checks' => $this->missingChecksForPet($pet),
        ];
    }
}
