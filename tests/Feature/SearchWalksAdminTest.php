<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SearchWalksAdminController;
use App\Http\Requests\Admin\SearchWalkRosterRequest;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LocalNetwork;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SearchWalkVolunteer;
use App\Models\User;
use App\Models\Zone;
use App\Services\SearchWalks\SearchWalkRoster;
use App\Services\Sponsors\ZoneResolver;
use App\Utils\Enums\LocalNetworkStatus;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\Utils\Enums\ZoneType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SearchWalksAdminController::class)]
#[CoversClass(SearchWalkRosterRequest::class)]
#[CoversClass(SearchWalkRoster::class)]
class SearchWalksAdminTest extends TestCase
{
    use DatabaseTransactions;

    /** Ushuaia: far from every factory default, so no stray rows fall inside a radius. */
    private const float LAT = -54.8019;

    private const float LNG = -68.3030;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        LostPet::query()->whereNotNull('search_walks_opted_in_at')->update(['search_walks_opted_in_at' => null]);
        FoundPet::query()->whereNotNull('search_walks_opted_in_at')->update(['search_walks_opted_in_at' => null]);
        SearchWalkVolunteer::query()->delete();
        Zone::query()->update(['is_active' => false]);
        app(ZoneResolver::class)->forget();

        Permission::findOrCreate('manage local networks');
        $this->staff = User::factory()->create();
        $this->staff->givePermissionTo('manage local networks');
    }

    public function test_only_staff_who_manage_local_networks_get_in(): void
    {
        $this->get(route('admin.search-walks.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.search-walks.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.search-walks.export'))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index'))
            ->assertOk()
            ->assertSee('Caminatas solidarias')
            ->assertSee('Nadie se anotó con estos filtros.');
    }

    public function test_it_lists_active_opted_in_cases_and_leaves_out_the_rest(): void
    {
        $this->optedIn(LostPet::class, name: 'Toby');
        $this->optedIn(FoundPet::class, name: 'Luna');
        $this->optedIn(LostPet::class, ['status' => PostStatus::REUNITED->value], name: 'Reencontrado');
        $this->optedIn(LostPet::class, ['search_walks_opted_in_at' => null], name: 'NoQuiere');

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index'))
            ->assertOk()
            ->assertSee('Toby')
            ->assertSee('Luna')
            ->assertDontSee('Reencontrado')
            ->assertDontSee('NoQuiere');
    }

    public function test_the_status_filter_reaches_closed_cases(): void
    {
        $this->optedIn(LostPet::class, name: 'Toby');
        $this->optedIn(LostPet::class, ['status' => PostStatus::REUNITED->value], name: 'Reencontrado');

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index', ['status' => PostStatus::REUNITED->value]))
            ->assertOk()
            ->assertSee('Reencontrado')
            ->assertDontSee('Toby');

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index', ['status' => 'all']))
            ->assertSee('Reencontrado')
            ->assertSee('Toby');
    }

    public function test_type_and_species_filters(): void
    {
        $this->optedIn(LostPet::class, name: 'Perrito', species: Species::DOG);
        $this->optedIn(FoundPet::class, name: 'Gatito', species: Species::CAT);
        $this->volunteer(User::factory()->create(['name' => 'Vecina Rosa']));

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index', ['type' => 'volunteer']))
            ->assertSee('Vecina Rosa')
            ->assertDontSee('Perrito')
            ->assertDontSee('Gatito');

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index', ['species' => Species::CAT->value]))
            ->assertSee('Gatito')
            ->assertDontSee('Perrito')
            ->assertDontSee('Vecina Rosa');
    }

    public function test_bad_filters_are_rejected(): void
    {
        $this->actingAs($this->staff)
            ->from(route('admin.search-walks.index'))
            ->get(route('admin.search-walks.index', ['type' => 'seen', 'status' => 'X']))
            ->assertSessionHasErrors(['type', 'status']);
    }

    public function test_one_person_with_two_posts_and_a_volunteer_signup_is_one_row(): void
    {
        $owner = User::factory()->create(['name' => 'Marta Owner']);
        $this->optedIn(LostPet::class, owner: $owner, name: 'Toby');
        $this->optedIn(FoundPet::class, owner: $owner, name: 'Luna');
        $this->volunteer($owner);

        $people = app(SearchWalkRoster::class)->people();

        $this->assertCount(1, $people);
        $this->assertEqualsCanonicalizing(['lost', 'found', 'volunteer'], $people->first()['reasons']->pluck('kind')->all());
        $this->assertSame(1, app(SearchWalkRoster::class)->groups($people)->first()['people']);
    }

    public function test_guest_posts_fold_by_contact_email(): void
    {
        $contact = Contact::factory()->create(['firstname' => 'Invitada', 'lastname' => 'Sin Cuenta', 'email' => 'Guest@Example.com', 'mobile' => '1155550000']);
        $this->optedIn(LostPet::class, ['user_id' => null, 'contact_id' => $contact->id], name: 'Toby');
        $other = Contact::factory()->create(['email' => 'guest@example.com ', 'mobile' => null]);
        $this->optedIn(FoundPet::class, ['user_id' => null, 'contact_id' => $other->id], name: 'Luna');

        $people = app(SearchWalkRoster::class)->people();

        $this->assertCount(1, $people);
        $this->assertSame('Invitada Sin Cuenta', $people->first()['name']);
        $this->assertSame('1155550000', $people->first()['phone']);
        $this->assertNull($people->first()['user_id']);
    }

    public function test_groups_use_the_catalog_then_free_text_then_sin_zona(): void
    {
        $zone = Zone::factory()->create(['name' => 'Palermo', 'slug' => 'palermo', 'type' => ZoneType::Neighborhood, 'is_active' => true]);
        app(ZoneResolver::class)->forget();

        $this->optedIn(LostPet::class, location: ['zone' => 'Palermo', 'city' => 'CABA']);
        $this->optedIn(LostPet::class, location: ['zone' => 'Villa Crespo', 'city' => 'CABA']);
        $this->optedIn(LostPet::class, location: ['zone' => 'villa crespo ', 'city' => 'CABA']);
        $this->optedIn(LostPet::class, location: ['zone' => '', 'city' => 'Bariloche']);
        $this->optedIn(LostPet::class, location: ['zone' => '', 'city' => '', 'state' => '']);

        $roster = app(SearchWalkRoster::class);
        $groups = $roster->groups($roster->people())->keyBy('key');

        $this->assertSame('catalog', $groups['zone:'.$zone->id]['source']);
        $this->assertSame(2, $groups['text:villa-crespo']['people']);
        $this->assertSame('text', $groups['text:villa-crespo']['source']);
        $this->assertSame(1, $groups['text:bariloche']['people']);
        $this->assertSame('none', $groups['none']['source']);
        $this->assertSame('none', $roster->groups($roster->people())->last()['key']);
    }

    public function test_groups_reaching_the_threshold_are_ready(): void
    {
        config()->set('biz.search_walks.min_group', 2);

        $this->optedIn(LostPet::class, location: ['zone' => 'Centro', 'city' => 'Ushuaia']);
        $this->volunteer(User::factory()->create(), ['zone' => 'Centro', 'city' => 'Ushuaia']);
        $this->optedIn(LostPet::class, location: ['zone' => 'Solo', 'city' => 'Ushuaia']);

        $roster = app(SearchWalkRoster::class);
        $groups = $roster->groups($roster->people())->keyBy('key');

        $this->assertTrue($groups['text:centro']['ready']);
        $this->assertSame(['people' => 2, 'lost' => 1, 'found' => 0, 'volunteers' => 1], collect($groups['text:centro'])->only(['people', 'lost', 'found', 'volunteers'])->all());
        $this->assertFalse($groups['text:solo']['ready']);

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index'))
            ->assertSee('lista para organizar');
    }

    public function test_people_inside_an_open_red_local_link_to_it_and_others_can_seed_one(): void
    {
        $network = LocalNetwork::factory()->create([
            'name' => 'Red Centro Ushuaia',
            'center_lat' => self::LAT,
            'center_lng' => self::LNG,
            'radius_km' => 2,
            'status' => LocalNetworkStatus::Active,
        ]);
        LocalNetwork::factory()->create([
            'name' => 'Red Cerrada',
            'center_lat' => self::LAT,
            'center_lng' => self::LNG,
            'radius_km' => 50,
            'status' => LocalNetworkStatus::Closed,
        ]);

        $inside = $this->optedIn(LostPet::class, name: 'Adentro', location: ['lat' => self::LAT + 0.001, 'lng' => self::LNG + 0.001, 'zone' => 'Centro']);
        $outside = $this->optedIn(LostPet::class, name: 'Afuera', location: ['lat' => self::LAT + 1, 'lng' => self::LNG + 1, 'zone' => 'Lejos']);

        $people = app(SearchWalkRoster::class)->people()->keyBy(fn (array $person): string => $person['case_pet']->name);

        $this->assertTrue($people['Adentro']['network']?->is($network));
        $this->assertNull($people['Afuera']['network']);
        $this->assertSame(1, app(SearchWalkRoster::class)->groups($people->values())->firstWhere('key', 'text:centro')['in_network']);

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index'))
            ->assertSee(route('admin.local-networks.show', $network), false)
            ->assertDontSee('Red Cerrada')
            ->assertSee('Crear Red Local desde este caso')
            ->assertSee('value="'.$outside->reference().'"', false)
            ->assertDontSee('value="'.$inside->reference().'"', false);
    }

    public function test_volunteer_only_rows_get_no_seed_button(): void
    {
        $this->volunteer(User::factory()->create(['name' => 'Vecina Rosa']));

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index'))
            ->assertSee('Vecina Rosa')
            ->assertDontSee('Crear Red Local desde este caso');
    }

    public function test_staff_link_to_the_user_screens_they_are_allowed_to_open(): void
    {
        $owner = User::factory()->create(['name' => 'Marta Owner', 'email' => 'marta@example.com']);
        $this->optedIn(LostPet::class, owner: $owner);
        $guestContact = Contact::factory()->create(['firstname' => 'Invitada', 'lastname' => '', 'email' => 'guest@example.com']);
        $this->optedIn(FoundPet::class, ['user_id' => null, 'contact_id' => $guestContact->id], name: 'Luna');

        $usersSearch = route('admin.users.index', ['search' => 'marta@example.com']);
        $activity = route('admin.users.activity', $owner);

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index'))
            ->assertDontSee($usersSearch, false)
            ->assertDontSee($activity, false)
            ->assertSee('sin cuenta');

        Permission::findOrCreate('view dashboard');
        Permission::findOrCreate('track users');
        $this->staff->givePermissionTo(['view dashboard', 'track users']);

        $this->actingAs($this->staff->fresh())
            ->get(route('admin.search-walks.index'))
            ->assertSee($usersSearch, false)
            ->assertSee($activity, false)
            ->assertDontSee(route('admin.users.index', ['search' => 'guest@example.com']), false);
    }

    public function test_the_zone_filter_narrows_the_people_list(): void
    {
        $this->optedIn(LostPet::class, name: 'Toby', location: ['zone' => 'Centro', 'city' => 'Ushuaia']);
        $this->optedIn(LostPet::class, name: 'Luna', location: ['zone' => 'Lejos', 'city' => 'Ushuaia']);

        $this->actingAs($this->staff)
            ->get(route('admin.search-walks.index', ['zone' => 'text:centro']))
            ->assertOk()
            ->assertSee('Personas')
            ->assertSee('en Centro')
            ->assertViewHas('people', fn ($people): bool => $people->total() === 1 && $people->first()['case_pet']->name === 'Toby');
    }

    public function test_the_export_follows_the_filters_and_skips_pagination(): void
    {
        $owner = User::factory()->create(['name' => 'Marta Owner', 'email' => 'marta@example.com']);
        $pet = $this->optedIn(LostPet::class, owner: $owner, name: 'Toby', location: ['zone' => 'Centro', 'city' => 'Ushuaia']);
        $this->volunteer($owner, ['zone' => 'Centro', 'city' => 'Ushuaia'], phone: '1199990000');
        $this->optedIn(FoundPet::class, name: 'Luna', location: ['zone' => 'Lejos', 'city' => 'Ushuaia']);

        $response = $this->actingAs($this->staff)
            ->get(route('admin.search-walks.export', ['zone' => 'text:centro']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $lines = array_values(array_filter(explode("\n", $response->streamedContent())));
        $this->assertCount(2, $lines);
        $this->assertStringContainsString('Nombre,Email,Teléfono', $lines[0]);
        $this->assertStringContainsString('"Marta Owner",marta@example.com,1199990000', $lines[1]);
        $this->assertStringContainsString('Perdido '.$pet->reference(), $lines[1]);
        $this->assertStringContainsString('Vecino', $lines[1]);
        $this->assertStringNotContainsString('Luna', $response->streamedContent());
    }

    /**
     * @param  class-string<LostPet|FoundPet>  $model
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $location
     */
    private function optedIn(string $model, array $attributes = [], ?User $owner = null, string $name = 'Toby', array $location = [], Species $species = Species::DOG): Pet
    {
        $pet = Pet::factory()->create(['name' => $name, 'species' => $species->value]);

        $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => ($owner ?? User::factory()->create())->id,
            'location_id' => Location::factory()->create(['lat' => self::LAT + 2, 'lng' => self::LNG + 2, 'zone' => 'Centro', 'city' => 'Ushuaia', ...$location])->id,
            'search_walks_opted_in_at' => now(),
            ...$attributes,
        ]);

        return $pet->refresh();
    }

    /**
     * @param  array<string, mixed>  $location
     */
    private function volunteer(User $user, array $location = [], ?string $phone = null): SearchWalkVolunteer
    {
        return SearchWalkVolunteer::factory()->create([
            'user_id' => $user->id,
            'location_id' => Location::factory()->create(['lat' => null, 'lng' => null, 'zone' => 'Centro', 'city' => 'Ushuaia', ...$location])->id,
            'phone' => $phone,
        ]);
    }
}
