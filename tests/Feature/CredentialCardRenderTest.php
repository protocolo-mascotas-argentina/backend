<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\PetCredential;
use App\Services\Credential\CredentialCardRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CredentialCardRenderer::class)]
class CredentialCardRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sheet_stays_on_a_single_page_with_the_longest_possible_card(): void
    {
        $credential = $this->crowdedCredential();

        $pdf = app(CredentialCardRenderer::class)->pdf($credential)->output();

        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page[^s]/', $pdf));
    }

    public function test_the_free_text_blocks_are_cut_to_what_the_card_holds(): void
    {
        $credential = $this->crowdedCredential();

        $data = app(CredentialCardRenderer::class)->viewData($credential);

        $this->assertLessThanOrEqual(130, mb_strlen((string) $data['marks']));
        $this->assertLessThanOrEqual(120, mb_strlen((string) $data['health']));
        $this->assertLessThanOrEqual(40, mb_strlen($data['breed']));
        $this->assertStringEndsWith('…', (string) $data['marks']);
    }

    public function test_the_measurements_lead_the_marks_so_they_survive_the_cut(): void
    {
        $credential = $this->crowdedCredential();

        $data = app(CredentialCardRenderer::class)->viewData($credential);

        $this->assertStringStartsWith('32.00 kg · 65 cm', (string) $data['marks']);
    }

    public function test_a_card_without_marks_or_breed_falls_back_instead_of_printing_blanks(): void
    {
        $pet = Pet::factory()->create([
            'breed' => '',
            'description' => '',
            'weight_kg' => null,
            'height_cm' => null,
        ]);

        $credential = PetCredential::factory()->forPet($pet)->create(['health_notes' => null]);

        $data = app(CredentialCardRenderer::class)->viewData($credential);

        $this->assertSame('Sin determinar', $data['breed']);
        $this->assertNull($data['marks']);
        $this->assertNull($data['health']);
    }

    public function test_the_printed_address_is_one_a_person_can_type(): void
    {
        $renderer = app(CredentialCardRenderer::class);

        $tokenOnly = PetCredential::factory()->create(['direct_access' => false]);

        $this->assertSame(
            str($this->route('credential.landing'))->after('://')->toString(),
            $renderer->viewData($tokenOnly)['verifyUrl']
        );

        $direct = PetCredential::factory()->create(['direct_access' => true]);

        $this->assertSame(
            str($direct->shortUrl())->after('://')->toString(),
            $renderer->viewData($direct)['verifyUrl']
        );
    }

    private function crowdedCredential(): PetCredential
    {
        $pet = Pet::factory()->create([
            'breed' => 'Ovejero Alemán de pelo largo cruza con caniche',
            'weight_kg' => 32,
            'height_cm' => 65,
            'description' => str_repeat('Mancha blanca en el pecho con forma de corazón. ', 6),
        ]);

        return PetCredential::factory()->forPet($pet)->create([
            'pet_name' => 'Bartolomeo Maximiliano',
            'microchip_id' => '900215000123456789',
            'tattoo_code' => 'ABCD-12345678',
            'health_notes' => str_repeat('Alergia alimentaria a la proteína de pollo. ', 6),
        ]);
    }

    private function route(string $name): string
    {
        return route($name);
    }
}
