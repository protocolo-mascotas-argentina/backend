<?php

namespace Tests\Feature;

use App\View\Components\Comparison\FewPhotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Feature\ReviewLists\Concerns\BuildsReviewLists;
use Tests\TestCase;

#[CoversClass(FewPhotos::class)]
class ComparisonFewPhotosTest extends TestCase
{
    use BuildsReviewLists;
    use RefreshDatabase;

    public function test_it_names_the_side_with_too_few_photos(): void
    {
        $this->blade('<x-comparison.few-photos :sides="$sides" />', ['sides' => [
            ['name' => 'Firulais', 'photos' => 2],
            ['name' => 'Luna', 'photos' => 3],
        ]])
            ->assertSee('Tenemos pocas fotos de Firulais')
            ->assertDontSee('de Luna')
            ->assertSee('comparar con más precisión');
    }

    public function test_it_names_both_sides_when_both_are_thin(): void
    {
        $this->blade('<x-comparison.few-photos :sides="$sides" />', ['sides' => [
            ['name' => 'Firulais', 'photos' => 0],
            ['name' => 'la mascota encontrada', 'photos' => 1],
        ]])->assertSee('Tenemos pocas fotos de Firulais y de la mascota encontrada');
    }

    public function test_it_stays_hidden_when_every_side_has_enough_photos(): void
    {
        $this->assertSame('', trim((string) $this->blade('<x-comparison.few-photos :sides="$sides" />', ['sides' => [
            ['name' => 'Firulais', 'photos' => 3],
            ['name' => 'Luna', 'photos' => 5],
        ]])));
    }

    public function test_the_comparison_and_sighting_reports_warn_about_few_photos(): void
    {
        Storage::fake('public');

        $lost = $this->lostPost(['pet_name' => 'Firulais']);

        $this->get(route('pet.matches.show', $this->comparison($lost)))
            ->assertOk()
            ->assertSee('Tenemos pocas fotos de Firulais');

        $this->get(route('pet.sightseeings.show', $this->sighting($lost)))
            ->assertOk()
            ->assertSee('Tenemos pocas fotos de Firulais');
    }
}
