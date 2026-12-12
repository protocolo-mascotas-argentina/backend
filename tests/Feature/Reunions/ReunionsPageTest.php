<?php

namespace Tests\Feature\Reunions;

use App\Http\Controllers\ReunionsController;
use App\Http\Requests\ReunionWallRequest;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ReunionsController::class)]
#[CoversClass(ReunionWallRequest::class)]
class ReunionsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('reunions.index'))->assertRedirect(route('login'));
    }

    public function test_members_see_the_wall_with_its_disclaimer_and_timings(): void
    {
        LostPet::factory()->create([
            'pet_name' => 'Toby',
            'species' => 'D',
            'status' => PostStatus::REUNITED->value,
            'lost_at' => now()->subDays(10),
            'reported_at' => now()->subDays(9),
            'reunited_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertSee('Reencuentros de la comunidad')
            ->assertSee('no necesariamente por Misión Mascota')
            ->assertSee('darle el cierre adecuado al caso')
            ->assertSee('Datos informados por las familias.')
            ->assertSee('Toby')
            ->assertSee('Aviso publicado')
            ->assertSee('1 día después')
            ->assertSee('Separados durante')
            ->assertSee('10 días');
    }

    public function test_each_card_quotes_the_case_number(): void
    {
        $post = LostPet::factory()->create(['pet_name' => 'Toby', 'species' => 'D', 'status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertSee('MMN '.$post->petable_id)
            ->assertDontSee(route('pet.profile', $post->petable_id), false);
    }

    public function test_members_read_the_familys_story(): void
    {
        $story = str_repeat('Lo buscamos por todo el barrio y una vecina lo reconoció por el afiche. ', 5);
        $lost = LostPet::factory()->create(['species' => 'D', 'status' => PostStatus::REUNITED->value]);
        $reunion = ReunitedPet::factory()->create([
            'lost_id' => $lost->id,
            'pet_name' => 'Ramona',
            'reunited_at' => now(),
            'story' => $story,
            'acknowledgements' => 'Gracias al grupo del barrio.',
        ]);
        $lost->forceFill(['reunited_pet_id' => $reunion->id])->save();

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertSee('Leer la historia')
            ->assertSee('La historia, contada por la familia')
            ->assertSee(trim($story))
            ->assertSee('Agradecimientos')
            ->assertSee('Gracias al grupo del barrio.');
    }

    public function test_reunions_without_a_story_carry_no_reader(): void
    {
        LostPet::factory()->create(['species' => 'D', 'status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertDontSee('La historia, contada por la familia');
    }

    public function test_the_stories_filter_keeps_only_reunions_with_a_story(): void
    {
        $lost = LostPet::factory()->create(['species' => 'D', 'status' => PostStatus::REUNITED->value]);
        $reunion = ReunitedPet::factory()->create(['lost_id' => $lost->id, 'pet_name' => 'Conhistoria', 'reunited_at' => now(), 'story' => 'Volvió solita a la puerta.']);
        $lost->forceFill(['reunited_pet_id' => $reunion->id])->save();

        LostPet::factory()->create(['pet_name' => 'Sinhistoria', 'species' => 'D', 'status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index', ['historias' => 1]))
            ->assertOk()
            ->assertSee('Conhistoria')
            ->assertDontSee('Sinhistoria');
    }

    public function test_reunions_that_started_here_are_honoured_humbly(): void
    {
        $lost = LostPet::factory()->create(['species' => 'D', 'status' => PostStatus::REUNITED->value]);
        $reunion = ReunitedPet::factory()->create(['lost_id' => $lost->id, 'pet_name' => 'Pochoclo', 'reunited_at' => now()->subMonth(), 'source' => 'mision_mascota']);
        $lost->forceFill(['reunited_pet_id' => $reunion->id])->save();

        LostPet::factory()->create(['pet_name' => 'Ramón', 'species' => 'D', 'status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertSeeInOrder(['empezaron con una coincidencia en Misión Mascota', 'Un reencuentro que empezó acá', 'Pochoclo', 'Ramón'])
            ->assertSee('el mérito es de quienes nunca dejaron de buscar');
    }

    public function test_the_humble_note_stays_away_when_no_reunion_started_here(): void
    {
        LostPet::factory()->create(['pet_name' => 'Ramón', 'species' => 'D', 'status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertDontSee('Un reencuentro que empezó acá')
            ->assertDontSee('el mérito es de quienes nunca dejaron de buscar');
    }

    public function test_the_empty_state_encourages_sharing(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index', ['especie' => 'C']))
            ->assertOk()
            ->assertSee('Todavía no hay reencuentros con estos filtros.');
    }

    public function test_filters_reach_the_wall(): void
    {
        LostPet::factory()->create(['pet_name' => 'Michi', 'species' => 'C', 'status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);
        LostPet::factory()->create(['pet_name' => 'Firulais', 'species' => 'D', 'status' => PostStatus::REUNITED->value, 'reunited_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index', ['especie' => 'C']))
            ->assertOk()
            ->assertSee('Michi')
            ->assertDontSee('Firulais');
    }

    public function test_an_unknown_species_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index', ['especie' => 'X']))
            ->assertSessionHasErrors('especie');
    }

    public function test_owners_with_an_open_post_are_invited_to_report_their_reunion(): void
    {
        $user = User::factory()->create();
        $post = LostPet::factory()->create(['user_id' => $user->id, 'pet_name' => 'Lola', 'status' => PostStatus::ACTIVE->value]);

        $this->actingAs($user)
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertSee('Avisar el reencuentro de Lola')
            ->assertSee(route('pet.action.reunited.create', $post->petable), false);
    }

    public function test_members_without_open_posts_get_no_report_button(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertSee('Contanos y cerremos el caso juntos.')
            ->assertDontSee('Avisar el reencuentro de');
    }
}
