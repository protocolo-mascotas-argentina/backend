<?php

namespace Tests\Feature;

use App\Enums\CalcoVenueType;
use App\Http\Controllers\Admin\CalcoDifusionAdminController;
use App\Models\CalcoDifusor;
use App\Models\CalcoVenue;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(CalcoDifusionAdminController::class)]
class CalcoDifusionAdminTest extends TestCase
{
    use DatabaseTransactions;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('manage calco downloads');
        $this->staff = User::factory()->create();
        $this->staff->givePermissionTo('manage calco downloads');
    }

    public function test_only_staff_with_the_permission_see_the_tab(): void
    {
        $venue = CalcoVenue::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('admin.calcos.difusion.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('admin.calcos.difusion.venues.thank', $venue))->assertForbidden();

        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index'))
            ->assertOk()
            ->assertSee('Difusión')
            ->assertSee($venue->name)
            ->assertSee('Av. Corrientes 5000');
    }

    public function test_shops_are_filtered_by_city_type_pending_thanks_and_duplicates(): void
    {
        $vet = CalcoVenue::factory()->create(['name' => 'Vet Norte', 'city' => 'Rosario', 'dedupe_key' => CalcoVenue::dedupeKeyFor('Vet Norte', 'Rosario')]);
        CalcoVenue::factory()->create(['name' => 'VET norte', 'city' => 'Rosario', 'dedupe_key' => CalcoVenue::dedupeKeyFor('VET norte', 'Rosario')]);
        $shop = CalcoVenue::factory()->create(['name' => 'Petshop Sur', 'type' => CalcoVenueType::PetShop, 'thanked_at' => now()]);

        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index', ['ciudad' => 'rosa']))
            ->assertSee('Vet Norte')->assertDontSee('Petshop Sur');
        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index', ['tipo' => 'petshop']))
            ->assertSee('Petshop Sur')->assertDontSee('Vet Norte');
        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index', ['estado' => 'pendientes']))
            ->assertSee('Vet Norte')->assertDontSee('Petshop Sur');
        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index', ['estado' => 'duplicados']))
            ->assertSee('Vet Norte')->assertSee('VET norte')->assertSee('posible duplicado')->assertDontSee('Petshop Sur');

        $this->assertNotSame($vet->id, $shop->id);
    }

    public function test_thanking_hiding_and_deleting_a_shop(): void
    {
        $venue = CalcoVenue::factory()->create();

        $this->actingAs($this->staff)->post(route('admin.calcos.difusion.venues.thank', $venue))->assertSessionHas('success');
        $this->assertNotNull($venue->refresh()->thanked_at);
        $this->assertSame($this->staff->id, $venue->thanked_by);

        $this->actingAs($this->staff)->post(route('admin.calcos.difusion.venues.thank', $venue));
        $this->assertNull($venue->refresh()->thanked_at);

        $this->actingAs($this->staff)->post(route('admin.calcos.difusion.venues.hide', $venue));
        $this->assertNotNull($venue->refresh()->hidden_at);
        $this->flushSession();
        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index'))->assertDontSee($venue->name);
        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index', ['estado' => 'ocultos']))->assertSee($venue->name);

        $this->actingAs($this->staff)->delete(route('admin.calcos.difusion.venues.destroy', $venue))->assertSessionHas('success');
        $this->assertSoftDeleted($venue);
    }

    public function test_the_difusor_roster_shows_areas_needs_and_shop_counts(): void
    {
        $needs = CalcoDifusor::factory()->create(['zone' => 'Barrio Norte', 'city' => 'Tucumán', 'needs_calcos' => true]);
        CalcoDifusor::factory()->create(['zone' => 'Centro', 'city' => 'Salta']);
        CalcoVenue::factory()->count(2)->create(['registered_by' => $needs->user_id]);

        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index', ['vista' => 'difusores']))
            ->assertSee('Barrio Norte')->assertSee('Centro')->assertSee('necesita calcos')->assertSee($needs->user->email);
        $this->actingAs($this->staff)->get(route('admin.calcos.difusion.index', ['vista' => 'difusores', 'necesita' => 1]))
            ->assertSee('Barrio Norte')->assertDontSee('Centro');

        $this->assertSame(2, CalcoDifusor::query()->withCount('venues')->find($needs->id)->venues_count);
    }
}
