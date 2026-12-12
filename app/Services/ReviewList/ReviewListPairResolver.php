<?php

namespace App\Services\ReviewList;

use App\Actions\ComparePetPair;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\SeenPet;
use InvalidArgumentException;

/**
 * Turns whatever a curator pastes into the pairs it names: an MMS or MMA code
 * points at an existing pair, and two MMN codes name a lost pet and its
 * counterpart, which is scored on the spot when the engine never paired them.
 */
class ReviewListPairResolver
{
    public function __construct(private readonly ComparePetPair $comparePetPair) {}

    /**
     * One pair per line or comma. Lines that do not resolve come back as
     * errors, the rest are still resolved.
     *
     * @return array{pairs: array<int, PetComparison|PetSightseeing>, errors: array<int, string>}
     */
    public function resolveMany(string $input): array
    {
        $pairs = [];
        $errors = [];

        foreach (preg_split('/[\r\n,;]+/', $input) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            try {
                $pairs[] = $this->resolve($line);
            } catch (InvalidArgumentException $e) {
                $errors[] = "{$line}: {$e->getMessage()}";
            }
        }

        return ['pairs' => $pairs, 'errors' => $errors];
    }

    /**
     * @throws InvalidArgumentException
     */
    public function resolve(string $line): PetComparison|PetSightseeing
    {
        if (PetComparison::isReference($line)) {
            return PetComparison::query()->whereReference($line)->first()
                ?? throw new InvalidArgumentException('no existe esa similitud');
        }

        if (PetSightseeing::isReference($line)) {
            return PetSightseeing::query()->whereReference($line)->first()
                ?? throw new InvalidArgumentException('no existe ese avistaje');
        }

        preg_match_all('/'.Pet::referencePrefix().'[\s\-#]*(\d+)/i', $line, $matches);

        if (count($matches[1]) !== 2) {
            throw new InvalidArgumentException('usá MMS 12, MMA 40 o MMN 123 + MMN 345');
        }

        return $this->pairPets((int) $matches[1][0], (int) $matches[1][1]);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function pairPets(?int $firstPetId, ?int $secondPetId): PetComparison|PetSightseeing
    {
        $posts = [$this->postOf($firstPetId), $this->postOf($secondPetId)];

        $lost = collect($posts)->first(fn ($post): bool => $post instanceof LostPet);
        $counterpart = collect($posts)->first(fn ($post): bool => $post instanceof FoundPet || $post instanceof SeenPet);

        if (! $lost instanceof LostPet || $counterpart === null) {
            throw new InvalidArgumentException('el par tiene que ser un perdido con un encontrado o un avistado');
        }

        return $counterpart instanceof FoundPet
            ? $this->comparison($lost, $counterpart)
            : $this->sighting($lost, $counterpart);
    }

    private function comparison(LostPet $lost, FoundPet $found): PetComparison
    {
        return PetComparison::query()
            ->where('lost_pet_id', $lost->id)
            ->where('found_pet_id', $found->id)
            ->first()
            ?? $this->comparePetPair->betweenLostAndFound($lost, $found);
    }

    private function sighting(LostPet $lost, SeenPet $seen): PetSightseeing
    {
        return PetSightseeing::query()
            ->where('lost_pet_id', $lost->id)
            ->where('seen_pet_id', $seen->id)
            ->first()
            ?? $this->comparePetPair->betweenLostAndSeen($lost, $seen);
    }

    /**
     * @throws InvalidArgumentException
     */
    private function postOf(?int $petId): LostPet|FoundPet|SeenPet
    {
        $pet = $petId === null ? null : Pet::query()->with(['lostPet', 'foundPet', 'seenPet'])->find($petId);

        if (! $pet instanceof Pet) {
            throw new InvalidArgumentException('no existe la mascota '.Pet::referencePrefix().' '.$petId);
        }

        return $pet->lostPet ?? $pet->foundPet ?? $pet->seenPet
            ?? throw new InvalidArgumentException("la mascota {$pet->reference()} no tiene publicación");
    }
}
