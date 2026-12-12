<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\QuickSightseeing;
use App\Models\User;
use App\Utils\Enums\Collar;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileRedesignViewTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(string $status = PostStatus::ACTIVE->value, ?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => $status,
            'expires_at' => now()->addDays(10),
            'user_id' => $userId ?? User::factory()->create()->id,
        ]);

        return $pet;
    }

    public function test_active_lost_pet_defaults_to_redesign_view(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewIs('pets.v2.show')
            ->assertSee('Toby')
            ->assertSee('Características')
            ->assertSee('Apoyá esta búsqueda')
            ->assertSee('Iniciá sesión para comentar');
    }

    public function test_comment_button_uses_component_scoped_action(): void
    {
        $pet = $this->makeLostPet();

        $html = $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('commentOrLogin()', false)
            ->assertDontSee('window.location.href = loginUrl', false)
            ->getContent();

        $this->assertStringContainsString('commentOrLogin() {', $html);
    }

    public function test_case_id_is_always_visible(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Caso MMN'.$pet->id);
    }

    public function test_owner_sees_management_section_but_guest_does_not(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet(PostStatus::ACTIVE->value, $owner->id);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Gestioná tu publicación');

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Gestioná tu publicación');
    }

    public function test_quick_whatsapp_button_points_to_official_support(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('https://wa.me/5491100000000', false);
    }

    public function test_reward_badge_sits_on_the_photo_without_the_details(): void
    {
        $pet = $this->makeLostPet();
        $pet->lostPet->update([
            'reward_optin' => true,
            'reward_type' => 'C',
            'reward_amount' => 30000,
            'reward_text' => 'Sin preguntas.',
        ]);

        $html = $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('$30.000')
            ->assertDontSee('Sin preguntas.')
            ->getContent();

        $heroStart = strpos($html, 'id="ficha"');
        $hero = substr($html, $heroStart, strpos($html, '</section>', $heroStart) - $heroStart);

        $this->assertStringContainsString('Hay Recompensa', $hero);
    }

    public function test_reward_badge_is_hidden_once_reunited(): void
    {
        $pet = $this->makeLostPet(PostStatus::REUNITED->value);
        $pet->lostPet->update(['reward_optin' => true]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Hay Recompensa');
    }

    public function test_a_found_post_never_shows_the_finder_reward_preference(): void
    {
        $pet = Pet::factory()->create();
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'reward_optin' => true,
            'reward_type' => 'C',
            'reward_amount' => 30000,
        ]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Hay Recompensa')
            ->assertDontSee('$30.000');
    }

    public function test_reward_amount_and_note_are_shown_only_to_the_team(): void
    {
        $pet = $this->makeLostPet();
        $pet->lostPet->update([
            'reward_optin' => true,
            'reward_amount' => 30000,
            'reward_text' => 'Sin preguntas.',
        ]);

        Permission::findOrCreate('manage posts');
        $moderator = User::factory()->create();
        $moderator->givePermissionTo('manage posts');

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Hay Recompensa')
            ->assertDontSee('$30.000');

        $this->actingAs($moderator)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('$30.000')
            ->assertSee('Sin preguntas.');
    }

    public function test_reward_card_is_hidden_when_no_reward_offered(): void
    {
        $pet = $this->makeLostPet();
        $pet->lostPet->update(['reward_optin' => false, 'reward_amount' => 30000]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Hay Recompensa');
    }

    public function test_matches_and_sightings_cards_show_when_present(): void
    {
        $pet = $this->makeLostPet();

        $foundPetPet = Pet::factory()->create();
        $foundPet = FoundPet::factory()->create([
            'petable_id' => $foundPetPet->id,
            'petable_type' => Pet::class,
        ]);

        PetComparison::create([
            'lost_pet_id' => $pet->lostPet->id,
            'found_pet_id' => $foundPet->id,
            'match' => 90,
            'score' => 90,
            'votes_balance' => 0,
            'distance' => 5,
            'version' => 1,
        ]);

        $pet->lostPet->quickSightseeings()->save(
            QuickSightseeing::factory()->make([
                'gps_latitude' => -34.592,
                'gps_longitude' => -58.42,
                'seen_at' => now()->subDay(),
            ])
        );

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Posibles coincidencias')
            ->assertSee('Ver todas las coincidencias')
            ->assertSee(route('pet.comparisons.index', $pet), false)
            ->assertSee('Avistamientos Rápidos Vinculados');
    }

    public function test_collar_color_renders_as_swatch_not_hex_text(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet(userId: $owner->id);
        $pet->update([
            'collar' => Collar::YES->value,
            'collar_color' => '#dc2626',
            'collar_description' => 'de cuero',
        ]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Lleva collar')
            ->assertSee('background-color: #dc2626', false)
            ->assertDontSee('>#dc2626<', false)
            ->assertSee('de cuero');
    }

    public function test_collar_no_status_shows_sin_collar(): void
    {
        $pet = $this->makeLostPet();
        $pet->update(['collar' => Collar::NO->value]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Sin collar')
            ->assertDontSee('Lleva collar');
    }

    public function test_collar_undetermined_status_does_not_claim_collar(): void
    {
        $pet = $this->makeLostPet();
        $pet->update(['collar' => Collar::UNDETERMINED->value]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Collar indeterminado')
            ->assertDontSee('Lleva collar');
    }

    public function test_regular_user_contact_button_targets_support_not_family(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Escribir a Misión Mascota')
            ->assertDontSee('Contactar a la familia por WhatsApp');
    }

    public function test_admin_contact_button_targets_family(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $pet = $this->makeLostPet();

        $this->actingAs($admin)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Contactar a la familia por WhatsApp')
            ->assertDontSee('Escribir a Misión Mascota');
    }

    public function test_facts_card_renders_story_and_additional_notes(): void
    {
        $pet = $this->makeLostPet();
        $pet->lostPet->update([
            'pet_name' => 'Toby',
            'additional_notes' => 'Es muy miedoso, no correr.',
        ]);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Soy Toby')
            ->assertSee('Es muy miedoso, no correr.');
    }

    public function test_hero_action_bar_shows_support_count_and_disabled_repost(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('heroActions', false)
            ->assertSee('apoyos solidarios')
            ->assertSee('No disponible');
    }

    public function test_hero_shows_comment_preview(): void
    {
        $author = User::factory()->create(['name' => 'Vecina Ana']);
        $pet = $this->makeLostPet();
        $pet->commentAsUser($author, 'La vi cerca de la plaza ayer.');

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Vecina Ana')
            ->assertSee('La vi cerca de la plaza ayer.');
    }

    public function test_authenticated_user_sees_inline_comment_composer(): void
    {
        $pet = $this->makeLostPet();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Agregá un comentario', false)
            ->assertSee('petComments', false)
            ->assertDontSee('Iniciá sesión para comentar');
    }

    public function test_guest_sees_login_prompt_and_no_composer(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Iniciá sesión para comentar')
            ->assertDontSee('Agregá un comentario', false);
    }

    public function test_comment_toggle_appears_when_more_than_preview(): void
    {
        $pet = $this->makeLostPet();

        foreach (range(1, 3) as $i) {
            $pet->commentAsUser(User::factory()->create(), "Comentario número {$i}.");
        }

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Ocultar comentarios')
            ->assertSee('Comentario número 3.');
    }

    public function test_comments_render_compact_relative_timestamp(): void
    {
        $pet = $this->makeLostPet();
        $pet->commentAsUser(User::factory()->create(), 'Novedad reciente.');

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('<time data-time=', false)
            ->assertSee('shortTimeAgo', false);
    }

    public function test_comment_preview_shows_most_recent_first(): void
    {
        $pet = $this->makeLostPet();
        $older = $pet->commentAsUser(User::factory()->create(), 'Comentario mas viejo.');
        $older->forceFill(['created_at' => now()->subDay()])->save();
        $pet->commentAsUser(User::factory()->create(), 'Comentario mas nuevo.');

        $html = $this->get(route('pet.profile', $pet))->assertOk()->getContent();

        $this->assertLessThan(
            strpos($html, 'Comentario mas viejo.'),
            strpos($html, 'Comentario mas nuevo.'),
            'The most recent comment should render before the older one.'
        );
    }
}
