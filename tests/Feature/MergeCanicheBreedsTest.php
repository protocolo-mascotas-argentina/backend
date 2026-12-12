<?php

namespace Tests\Feature;

use App\Enums\PetPostKind;
use App\Models\Breed;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Posts\PetPostFilters;
use App\Services\Posts\PetPostQuery;
use App\Utils\Animals\Breeds;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(Breed::class)]
#[CoversClass(Breeds::class)]
class MergeCanicheBreedsTest extends TestCase
{
    use RefreshDatabase;

    private function breed(string $name): Breed
    {
        return Breed::create(['species' => Species::DOG->value, 'name' => $name, 'popularity' => 1, 'enabled' => true]);
    }

    private function pet(Breed $breed, ?int $size): Pet
    {
        return Pet::factory()->create(['species' => Species::DOG->value, 'breed_id' => $breed->id, 'size' => $size]);
    }

    private function runMigration(): void
    {
        (require database_path('migrations/2026_11_27_182958_merge_caniche_breeds.php'))->up();
    }

    /**
     * @return array{Breed, Breed, Breed}
     */
    private function caniches(): array
    {
        return [$this->breed('Caniche toy'), $this->breed('Caniche mediano'), $this->breed('Caniche (o Poodle) Estandart')];
    }

    public function test_the_breed_with_most_pets_survives_and_the_others_redirect_to_it(): void
    {
        [$toy, $mediano, $estandar] = $this->caniches();
        $this->pet($mediano, 3);
        $this->pet($mediano, 3);
        $this->pet($toy, 1);

        $this->runMigration();

        $mediano->refresh();
        $this->assertSame('Caniche (Poodle)', $mediano->name);
        $this->assertSame('poodle, toy, mini, mediano, estándar', $mediano->alt_name);
        $this->assertNull($mediano->merged_into_id);
        $this->assertSame($mediano->id, $toy->refresh()->merged_into_id);
        $this->assertSame($mediano->id, $estandar->refresh()->merged_into_id);
        $this->assertSame(3, Pet::query()->where('breed_id', $mediano->id)->count());
    }

    public function test_an_empty_size_is_filled_from_the_old_breed_and_a_set_size_is_kept(): void
    {
        [$toy, $mediano, $estandar] = $this->caniches();
        $toyPet = $this->pet($toy, null);
        $medianoPet = $this->pet($mediano, null);
        $estandarPet = $this->pet($estandar, null);
        $sizedToyPet = $this->pet($toy, 5);

        $this->runMigration();

        $this->assertSame(1, $toyPet->refresh()->size);
        $this->assertSame(3, $medianoPet->refresh()->size);
        $this->assertSame(4, $estandarPet->refresh()->size);
        $this->assertSame(5, $sizedToyPet->refresh()->size);
    }

    public function test_every_changed_pet_gets_one_activity_entry_with_its_old_breed(): void
    {
        [$toy, $mediano] = $this->caniches();
        $this->pet($toy, 2);
        $this->pet($toy, 2);
        $movedPet = $this->pet($mediano, null);
        $untouchedPet = $this->pet($toy, 2);

        $this->runMigration();

        $entry = Activity::query()->where('subject_type', Pet::class)->where('subject_id', $movedPet->id)->sole();
        $this->assertSame($mediano->id, $entry->properties['old_breed_id']);
        $this->assertSame($toy->id, $entry->properties['new_breed_id']);
        $this->assertSame(3, $entry->properties['size_filled']);
        $this->assertStringContainsString('(via soporte)', $entry->description);
        $this->assertFalse(Activity::query()->where('subject_type', Pet::class)->where('subject_id', $untouchedPet->id)->exists());
    }

    public function test_running_twice_changes_nothing_more(): void
    {
        [$toy, $mediano] = $this->caniches();
        $this->pet($toy, null);
        $this->pet($mediano, null);

        $this->runMigration();
        $logged = Activity::query()->count();
        $this->runMigration();

        $this->assertSame($logged, Activity::query()->count());
        $this->assertSame(1, Breed::query()->where('name', 'Caniche (Poodle)')->count());
        $this->assertSame($toy->id, $mediano->refresh()->merged_into_id);
    }

    public function test_without_caniche_rows_nothing_happens(): void
    {
        $labrador = $this->breed('Labrador');

        $this->runMigration();

        $this->assertSame('Labrador', $labrador->refresh()->name);
        $this->assertFalse(Breed::query()->where('name', 'Caniche (Poodle)')->exists());
    }

    public function test_former_sizes_now_share_one_breed_for_matching(): void
    {
        [$toy, $mediano] = $this->caniches();
        $toyPet = $this->pet($toy, 1);
        $medianoPet = $this->pet($mediano, 3);

        $this->runMigration();

        $this->assertSame($toyPet->refresh()->breed_id, $medianoPet->refresh()->breed_id);
    }

    public function test_saving_a_pet_with_a_merged_breed_stores_the_survivor(): void
    {
        $survivor = $this->breed('Caniche (Poodle)');
        $retired = Breed::create(['species' => Species::DOG->value, 'name' => 'Caniche toy', 'merged_into_id' => $survivor->id]);

        $pet = Pet::factory()->create(['breed_id' => $retired->id]);

        $this->assertSame($survivor->id, $pet->refresh()->breed_id);
    }

    public function test_saving_a_pet_with_a_live_breed_keeps_it(): void
    {
        $labrador = $this->breed('Labrador');

        $pet = Pet::factory()->create(['breed_id' => $labrador->id]);

        $this->assertSame($labrador->id, $pet->refresh()->breed_id);
    }

    public function test_breed_pickers_leave_merged_breeds_out(): void
    {
        Cache::flush();
        $survivor = $this->breed('Caniche (Poodle)');
        Breed::create(['species' => Species::DOG->value, 'name' => 'Caniche toy', 'merged_into_id' => $survivor->id]);

        $values = app(Breeds::class)->getValues(Species::DOG);

        $this->assertSame([$survivor->id => 'Caniche (Poodle)'], $values->all());
    }

    public function test_a_merged_breed_resolves_to_its_survivor(): void
    {
        $survivor = $this->breed('Caniche (Poodle)');
        $retired = Breed::create(['species' => Species::DOG->value, 'name' => 'Caniche toy', 'merged_into_id' => $survivor->id]);

        $this->assertTrue($retired->resolved()->is($survivor));
        $this->assertTrue($survivor->resolved()->is($survivor));
        $this->assertSame($survivor->id, Breed::canonicalId($retired->id));
        $this->assertSame($survivor->id, Breed::canonicalId($survivor->id));
        $this->assertSame(999999, Breed::canonicalId(999999));
        $this->assertNull(Breed::canonicalId(null));
    }

    public function test_searching_by_a_merged_breed_id_finds_pets_of_the_survivor(): void
    {
        $survivor = $this->breed('Caniche (Poodle)');
        $retired = Breed::create(['species' => Species::DOG->value, 'name' => 'Caniche toy', 'merged_into_id' => $survivor->id]);
        $pet = $this->pet($survivor, 1);
        $post = LostPet::factory()->create(['species' => Species::DOG->value, 'petable_type' => Pet::class, 'petable_id' => $pet->id]);

        $found = app(PetPostQuery::class)->builder(new PetPostFilters(kind: PetPostKind::Lost, breedId: $retired->id))->pluck('id');

        $this->assertSame([$post->id], $found->all());
    }
}
