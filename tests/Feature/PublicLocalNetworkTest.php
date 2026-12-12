<?php

namespace Tests\Feature;

use App\Http\Controllers\PublicLocalNetworkController;
use App\Models\LocalNetwork;
use App\Models\LocalNetworkMember;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\LocalNetworkMemberRole;
use App\Utils\Enums\LocalNetworkStatus;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PublicLocalNetworkController::class)]
class PublicLocalNetworkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_index_lists_only_active_networks(): void
    {
        config()->set('biz.whatsapp_support_phone', '5491100000000');

        $active = LocalNetwork::factory()->create([
            'name' => 'Red Activa Publica',
            'status' => LocalNetworkStatus::Active,
        ]);
        $forming = LocalNetwork::factory()->create([
            'name' => 'Red En Formacion Oculta',
            'status' => LocalNetworkStatus::Forming,
        ]);

        $this->get(route('local-network.index'))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee($forming->name)
            ->assertSee('Cómo funciona una Red Local', false)
            ->assertSee('todos se ayudan entre todos', false)
            ->assertSee('Reglas básicas de una Red Local', false)
            ->assertSee('escribinos y contanos en qué zona querés colaborar', false)
            ->assertDontSee('https://wa.me/5491100000000', false)
            ->assertSee('Tu participación siempre es voluntaria', false)
            ->assertSee('puede pausarse o cerrarse', false);
    }

    public function test_authenticated_user_can_also_see_support_whatsapp_for_join_interest(): void
    {
        config()->set('biz.whatsapp_support_phone', '5491100000000');

        $network = LocalNetwork::factory()->create([
            'status' => LocalNetworkStatus::Active,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('local-network.show', $network))
            ->assertOk()
            ->assertSee('escribinos y contanos en qué zona querés colaborar', false)
            ->assertSee('https://wa.me/5491100000000', false);
    }

    public function test_show_returns_404_for_closed_network(): void
    {
        $network = LocalNetwork::factory()->create(['status' => LocalNetworkStatus::Closed]);

        $this->get(route('local-network.show', $network))->assertNotFound();
    }

    public function test_show_displays_confirmed_member_case_codes(): void
    {
        $network = LocalNetwork::factory()->create(['status' => LocalNetworkStatus::Active]);

        $member = User::factory()->create();
        LocalNetworkMember::factory()->create([
            'local_network_id' => $network->id,
            'user_id' => $member->id,
            'role' => LocalNetworkMemberRole::Member,
            'status' => 'active',
        ]);

        $pet = Pet::factory()->create(['name' => 'Firulais']);
        LostPet::factory()->create([
            'user_id' => $member->id,
            'status' => PostStatus::ACTIVE->value,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        $this->get(route('local-network.show', $network))
            ->assertOk()
            ->assertSee('Firulais')
            ->assertSee('MMN '.$pet->id);
    }

    public function test_show_does_not_expose_non_member_cases(): void
    {
        $network = LocalNetwork::factory()->create(['status' => LocalNetworkStatus::Active]);

        $stranger = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'CasoPrivadoNoMiembro']);
        LostPet::factory()->create([
            'user_id' => $stranger->id,
            'status' => PostStatus::ACTIVE->value,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
        ]);

        $this->get(route('local-network.show', $network))
            ->assertOk()
            ->assertDontSee('CasoPrivadoNoMiembro');
    }
}
