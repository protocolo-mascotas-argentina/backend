<?php

namespace Tests\Feature;

use App\Http\Controllers\PetMatchController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\Comparison\ComparisonTraits;
use App\Settings\MatchingSettings;
use App\Utils\Enums\Gender;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetMatchController::class)]
#[CoversClass(ComparisonTraits::class)]
class PetMatchReportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('manage posts');

        // These pages build the shareable picture: keep it out of the real storage.
        Storage::fake('public');
    }

    public function test_the_matches_index_shows_each_coincidence_as_a_card(): void
    {
        $comparison = $this->comparison();

        $this->get(route('pet.matches.index'))
            ->assertOk()
            ->assertSee($comparison->reference())
            ->assertSee('Coincidencia')
            ->assertSee('>92<', false)
            ->assertSee('Perdido')
            ->assertSee('Encontrada')
            ->assertSee('4 km')
            ->assertSee('Se parecen')
            ->assertSee('No se parecen')
            ->assertSee('Ver informe');
    }

    public function test_the_report_button_closes_the_card_it_belongs_to(): void
    {
        $comparison = $this->comparison();

        $response = $this->get(route('pet.matches.index'));
        $content = $response->getContent();

        $response->assertOk();

        /* Card is a flex column and the action bar is pushed to its bottom edge,
           so the button can never float mid-card next to the following one. */
        $this->assertStringContainsString('flex h-full flex-col', $content);
        $this->assertStringContainsString('mt-auto', $content);

        /* The button names its own coincidence, so it reads as this card's action. */
        $response->assertSee('Ver informe de la coincidencia '.$comparison->reference(), false);
        $this->assertStringContainsString(
            $comparison->reference(),
            substr($content, strpos($content, route('pet.matches.show', $comparison->id))),
        );
    }

    public function test_the_matches_index_counts_coincidences_and_cases(): void
    {
        $comparison = $this->comparison();

        MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
            'state' => MatchCaseState::ClosedReunited,
        ]);

        $response = $this->get(route('pet.matches.index'));

        $response->assertOk();
        $response->assertSee('Coincidencias');
        $response->assertSee('Casos abiertos');
        $response->assertViewHas('totalComparisons', 1);
        $response->assertViewHas('openCases', 0);
    }

    public function test_the_matches_index_says_so_when_there_is_nothing_to_review(): void
    {
        $this->get(route('pet.matches.index'))
            ->assertOk()
            ->assertSee('Por ahora no hay coincidencias')
            ->assertDontSee('Ver informe');
    }

    public function test_the_matches_index_explains_how_to_collaborate(): void
    {
        $response = $this->get(route('pet.matches.index'));

        $response->assertOk();
        $response->assertSee('¿Cómo ayudo desde acá?', false);
        $response->assertSee('El equipo se pone en contacto.', false);
        $response->assertSee('varios votos a favor', false);
        $response->assertSee('Quiero ser voluntario', false);
        $response->assertSee('Revisá la coincidencia.', false);
        $response->assertSee('Compará las fotos y características.', false);
        $response->assertSee('Votá.', false);
    }

    public function test_the_matches_index_exposes_its_opengraph_metadata(): void
    {
        $response = $this->get(route('pet.matches.index'));

        $response->assertOk();
        $response->assertSee('Posibles Coincidencias entre Mascotas Perdidas y Encontradas', false);
        $response->assertSee(asset('/storage/site/opengraph/similitudes.png'), false);
        $response->assertSee('Revisá posibles coincidencias entre mascotas perdidas, encontradas y avistadas', false);
        $response->assertSee('<link rel="canonical" href="'.route('pet.matches.index').'"', false);
    }

    public function test_the_report_reads_the_two_pets_trait_by_trait(): void
    {
        $comparison = $this->comparison(
            ['gender' => Gender::MALE->value, 'size' => 3, 'breed' => 'Caniche', ...$this->colors('#000000')],
            ['gender' => Gender::FEMALE->value, 'size' => 3, 'breed' => 'Caniche', ...$this->colors('#FFFFFF')],
        );

        $rows = collect(app(ComparisonTraits::class)->rows($comparison))->keyBy('label');

        $this->assertSame(ComparisonTraits::DIFFER, $rows['Sexo']['status']);
        $this->assertSame('Macho', $rows['Sexo']['lost']);
        $this->assertSame('Hembra', $rows['Sexo']['found']);
        $this->assertSame(ComparisonTraits::MATCH, $rows['Porte']['status']);
        $this->assertSame(ComparisonTraits::MATCH, $rows['Raza']['status']);
        $this->assertSame(ComparisonTraits::DIFFER, app(ComparisonTraits::class)->coatColors($comparison)['status']);
    }

    public function test_a_trait_missing_on_either_side_is_neither_a_match_nor_a_difference(): void
    {
        $comparison = $this->comparison(['breed' => 'Caniche'], ['breed' => null]);

        $rows = collect(app(ComparisonTraits::class)->rows($comparison))->keyBy('label');

        $this->assertSame(ComparisonTraits::UNKNOWN, $rows['Raza']['status']);
        $this->assertSame('Sin dato', $rows['Raza']['found']);
    }

    public function test_the_declared_age_is_read_with_tolerance(): void
    {
        $expected = [
            0 => ComparisonTraits::MATCH,
            2 => ComparisonTraits::MATCH,
            3 => ComparisonTraits::NEAR,
            5 => ComparisonTraits::NEAR,
            6 => ComparisonTraits::LOOSE,
            7 => ComparisonTraits::DIFFER,
            11 => ComparisonTraits::DIFFER,
        ];

        foreach ($expected as $yearsApart => $status) {
            $comparison = $this->comparison(
                ['date_of_birth' => now()->subYears(3)],
                ['date_of_birth' => now()->subYears(3 + $yearsApart)],
            );

            $row = collect(app(ComparisonTraits::class)->rows($comparison))->firstWhere('label', 'Edad');

            $this->assertSame($status, $row['status'], "Con {$yearsApart} años de diferencia.");
        }
    }

    public function test_the_age_row_says_how_far_apart_the_two_estimates_are(): void
    {
        $comparison = $this->comparison(
            ['date_of_birth' => now()->subYears(2)],
            ['date_of_birth' => now()->subYears(3)],
        );

        $row = collect(app(ComparisonTraits::class)->rows($comparison))->firstWhere('label', 'Edad');

        $this->assertSame('1 año de diferencia', $row['note']);
    }

    public function test_a_visitor_sees_the_comparison_with_both_vote_options(): void
    {
        $comparison = $this->comparison();

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('¿Son la misma mascota?')
            ->assertSee('Se parecen')
            ->assertSee('No se parecen')
            ->assertSee('Dato por dato')
            ->assertSee('Similitud del motor: '.$comparison->match.'%');
    }

    public function test_the_similarity_is_put_in_words_against_the_match_threshold(): void
    {
        $comparison = $this->comparison();

        app(MatchingSettings::class)->fill(['matchThreshold' => 80])->save();

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Muy parecidas');

        app(MatchingSettings::class)->fill(['matchThreshold' => 95])->save();

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Parecidas')
            ->assertDontSee('Muy parecidas');
    }

    public function test_the_trait_summary_counts_only_traits_both_posts_declare(): void
    {
        $comparison = $this->comparison(
            ['gender' => Gender::MALE->value, 'size' => 3, 'breed' => 'Caniche', ...$this->colors('#000000')],
            ['gender' => Gender::FEMALE->value, 'size' => 3, 'breed' => null, ...$this->colors('#000000')],
        );

        $rows = [
            ...app(ComparisonTraits::class)->rows($comparison),
            app(ComparisonTraits::class)->coatColors($comparison),
        ];
        $known = collect($rows)->reject(fn (array $row): bool => $row['status'] === ComparisonTraits::UNKNOWN);

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertViewHas('traitsSummary', [
                'matching' => $known->where('status', ComparisonTraits::MATCH)->count(),
                'known' => $known->count(),
            ]);
    }

    public function test_the_photos_come_before_the_details_and_both_posts_keep_their_reference(): void
    {
        $comparison = $this->comparison();

        $response = $this->get(route('pet.matches.show', $comparison))->assertOk();

        $response->assertSeeInOrder([
            '¿Son la misma mascota?',
            $comparison->lostPet->petable->reference(),
            $comparison->foundPet->petable->reference(),
            'Historia del perdido',
            '¿Qué pasa después?',
            'Dato por dato',
            'Compartir esta comparativa',
            'Similitud '.$comparison->reference(),
        ]);
    }

    public function test_the_report_offers_both_ways_of_looking_at_the_photos(): void
    {
        $comparison = $this->comparison();

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Lado a lado')
            ->assertSee('Superpuestas')
            ->assertSee('Alternar solo')
            ->assertDontSee('>Alternar</button>', false)
            ->assertViewHas('lostPhotos')
            ->assertViewHas('foundPhotos');
    }

    public function test_the_report_explains_that_encontrado_means_a_pet_in_transit(): void
    {
        $comparison = $this->comparison();

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('en tránsito')
            ->assertSee('alguien la encontró y la cuida', false);
    }

    public function test_a_moderator_can_open_the_process_from_the_report(): void
    {
        $comparison = $this->comparison();

        $moderator = User::factory()->create(['email_verified_at' => now()]);
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)
            ->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Habilitar para revisión');
    }

    public function test_an_open_case_replaces_the_call_to_action_with_its_state(): void
    {
        $comparison = $this->comparison();

        MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
        ]);

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Esta coincidencia ya es un caso en curso')
            ->assertDontSee('Habilitar para revisión');
    }

    public function test_a_closed_case_leaves_its_coincidence_greyed_out_on_the_list(): void
    {
        $comparison = $this->comparison();

        MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
            'state' => MatchCaseState::Discarded->value,
            'closed_at' => now(),
        ]);

        $this->get(route('pet.matches.index'))
            ->assertOk()
            ->assertSee('grayscale', false)
            ->assertSee('Descartada')
            ->assertSee('Esta coincidencia ya fue revisada por el equipo.')
            ->assertDontSee('Se parecen')
            ->assertDontSee('No se parecen');
    }

    public function test_an_open_case_leaves_its_coincidence_votable_on_the_list(): void
    {
        $comparison = $this->comparison();

        MatchCase::factory()->create([
            'pet_comparison_id' => $comparison->id,
            'lost_pet_id' => $comparison->lost_pet_id,
            'found_pet_id' => $comparison->found_pet_id,
            'state' => MatchCaseState::Verifying->value,
        ]);

        $this->get(route('pet.matches.index'))
            ->assertOk()
            ->assertSee('Se parecen')
            ->assertDontSee('grayscale', false);
    }

    /**
     * The factory paints three random colours on every pet, which would make
     * any two pets share one sooner or later.
     *
     * @return array<string, ?string>
     */
    private function colors(string $color): array
    {
        return ['coat_color_1' => $color, 'coat_color_2' => null, 'coat_color_3' => null];
    }

    /**
     * @param  array<string, mixed>  $lostTraits
     * @param  array<string, mixed>  $foundTraits
     */
    private function comparison(array $lostTraits = [], array $foundTraits = []): PetComparison
    {
        $defaults = ['species' => Species::DOG->value];

        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create(array_merge($defaults, $lostTraits)),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create(array_merge($defaults, $foundTraits)),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }
}
