<?php

use App\Models\Breed;
use App\Models\Pet;
use App\Utils\Enums\Species;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

return new class extends Migration
{
    /**
     * Old breed name => size it implied (1 Muy Pequeño .. 5 Muy Grande).
     *
     * @var array<string, int>
     */
    private const array CANICHES = [
        'Caniche toy' => 1,
        'Caniche mediano' => 3,
        'Caniche (o Poodle) Estandart' => 4,
    ];

    private const string SURVIVOR_NAME = 'Caniche (Poodle)';

    private const string SURVIVOR_ALT_NAME = 'poodle, toy, mini, mediano, estándar';

    /**
     * The three caniche sizes become one breed. The row with the most pets
     * survives under a new name; the others stay as redirects so reprocessed
     * submissions still land on it. The size each old breed implied fills
     * an empty pet size, since the name no longer carries it.
     */
    public function up(): void
    {
        $dogBreeds = Breed::query()->where('species', Species::DOG->value);

        if ((clone $dogBreeds)->where('name', self::SURVIVOR_NAME)->exists()) {
            return;
        }

        $caniches = $dogBreeds->whereIn('name', array_keys(self::CANICHES))->withCount('pets')->get();

        if ($caniches->isEmpty()) {
            return;
        }

        $survivor = $caniches->sortByDesc('pets_count')->first();

        foreach ($caniches as $oldBreed) {
            Pet::query()
                ->where('breed_id', $oldBreed->id)
                ->each(fn (Pet $pet) => $this->movePet($pet, $oldBreed, $survivor));
        }

        $survivor->update(['name' => self::SURVIVOR_NAME, 'alt_name' => self::SURVIVOR_ALT_NAME]);

        $caniches->reject(fn (Breed $breed): bool => $breed->is($survivor))
            ->each(fn (Breed $breed) => $breed->update(['merged_into_id' => $survivor->id]));

        Cache::forget('breeds_for_'.Species::DOG->value);
    }

    private function movePet(Pet $pet, Breed $oldBreed, Breed $survivor): void
    {
        $properties = ['type' => 'info', 'old_breed_id' => $oldBreed->id, 'new_breed_id' => $survivor->id];

        $pet->breed_id = $survivor->id;

        if ($pet->size === null) {
            $pet->size = self::CANICHES[$oldBreed->name];
            $properties['size_filled'] = $pet->size;
        }

        if (! $pet->isDirty()) {
            return;
        }

        $pet->save();

        activity()
            ->performedOn($pet)
            ->withProperties($properties)
            ->log("unificó raza '{$oldBreed->name}' ({$oldBreed->id}) en '".self::SURVIVOR_NAME."' ({$survivor->id}) (via soporte)");
    }

    public function down(): void
    {
        // Each moved pet's old breed id is in its activity log entry (old_breed_id).
    }
};
