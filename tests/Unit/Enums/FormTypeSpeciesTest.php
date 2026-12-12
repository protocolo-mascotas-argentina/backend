<?php

namespace Tests\Unit\Enums;

use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(FormType::class)]
#[CoversClass(Species::class)]
class FormTypeSpeciesTest extends TestCase
{
    /**
     * @return array<string, array{FormType, FormType}>
     */
    public static function counterparts(): array
    {
        return [
            'lost' => [FormType::LOST_DOG, FormType::LOST_CAT],
            'found' => [FormType::FOUND_DOG, FormType::FOUND_CAT],
            'seen' => [FormType::SEEN_DOG, FormType::SEEN_CAT],
            'reunited' => [FormType::REUNITED_DOG, FormType::REUNITED_CAT],
            'credential' => [FormType::CREDENTIAL_DOG, FormType::CREDENTIAL_CAT],
        ];
    }

    #[DataProvider('counterparts')]
    public function test_dog_and_cat_forms_map_onto_each_other(FormType $dog, FormType $cat): void
    {
        $this->assertSame(Species::DOG, $dog->species());
        $this->assertSame(Species::CAT, $cat->species());

        $this->assertSame($cat, $dog->forSpecies(Species::CAT));
        $this->assertSame($dog, $cat->forSpecies(Species::DOG));
    }

    #[DataProvider('counterparts')]
    public function test_same_species_returns_the_form_itself(FormType $dog, FormType $cat): void
    {
        $this->assertSame($dog, $dog->forSpecies(Species::DOG));
        $this->assertSame($cat, $cat->forSpecies(Species::CAT));
    }

    public function test_forms_for_any_pet_have_no_species_to_move(): void
    {
        foreach ([FormType::SEEN_PET, FormType::REUNITED_PET] as $formType) {
            $this->assertNull($formType->species());
            $this->assertNull($formType->forSpecies(Species::DOG));
            $this->assertNull($formType->forSpecies(Species::CAT));
        }
    }

    public function test_species_choices_leave_out_the_current_one(): void
    {
        $this->assertSame(['C' => 'Gato'], Species::choicesExcept(Species::DOG));
        $this->assertSame(['D' => 'Perro'], Species::choicesExcept(Species::CAT));
        $this->assertSame(['D' => 'Perro', 'C' => 'Gato'], Species::choicesExcept(null));
    }
}
