<?php

namespace Tests\Feature;

use App\Actions\GeoCodeAddressString;
use App\Enums\CalcoVenueRegistrant;
use App\Enums\CalcoVenueType;
use App\Http\Controllers\Store\CalcoVenueController;
use App\Http\Requests\StoreCalcoVenueRequest;
use App\Models\CalcoDifusor;
use App\Models\CalcoVenue;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\TestCase;

#[CoversClass(CalcoVenueController::class)]
#[CoversClass(StoreCalcoVenueRequest::class)]
#[CoversClass(CalcoVenue::class)]
class CalcoVenueTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('store.calcos.difusion.venues.create'))->assertRedirect(route('login'));
    }

    public function test_a_difusor_registers_a_shop_with_no_approval_and_it_is_geocoded_quietly(): void
    {
        $this->mock(GeoCodeAddressString::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')
            ->with('Av. Colón 1234, Mar del Plata, Buenos Aires, Argentina')
            ->andReturn(['lat' => -38.0, 'lng' => -57.55, 'formatted_address' => 'Av. Colón 1234, Mar del Plata']));
        $difusor = CalcoDifusor::factory()->create(['city' => 'Mar del Plata', 'province' => 'Buenos Aires']);

        $this->actingAs($difusor->user)->get(route('store.calcos.difusion.venues.create'))
            ->assertOk()
            ->assertSee('value="Mar del Plata"', false);

        $this->actingAs($difusor->user)->post(route('store.calcos.difusion.venues.store'), $this->payload())
            ->assertRedirect(route('store.calcos.difusion').'#sumarte')
            ->assertSessionHas('difusion', fn (string $message): bool => str_contains($message, 'Veterinaria San Roque'));

        $venue = CalcoVenue::query()->sole();
        $this->assertSame($difusor->user_id, $venue->registered_by);
        $this->assertSame(CalcoVenueRegistrant::Difusor, $venue->registrant);
        $this->assertSame(CalcoVenueType::Veterinary, $venue->type);
        $this->assertSame('@sanroque', $venue->social);
        $this->assertSame(-38.0, $venue->lat);
        $this->assertSame('veterinaria-san-roque|mar-del-plata', $venue->dedupe_key);
        $this->assertNotNull($venue->owner_consent_at);
        $this->assertNull($venue->hidden_at);
        $this->assertDatabaseHas('activity_log', ['subject_type' => CalcoVenue::class, 'subject_id' => $venue->id]);

        $this->actingAs($difusor->user)->get(route('store.calcos.difusion'))
            ->assertSee('Locales que registraste')
            ->assertSee('Veterinaria San Roque')
            ->assertDontSee('Av. Colón 1234');
    }

    public function test_the_owner_can_register_without_being_a_difusor_and_a_failed_geocode_does_not_block(): void
    {
        $this->mock(GeoCodeAddressString::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')->andThrow(new RuntimeException('quota')));
        $owner = User::factory()->create();

        $this->actingAs($owner)->post(route('store.calcos.difusion.venues.store'), $this->payload(['registrant' => 'owner', 'social' => '', 'calco_reference' => '']))
            ->assertRedirect();

        $venue = CalcoVenue::query()->sole();
        $this->assertSame(CalcoVenueRegistrant::Owner, $venue->registrant);
        $this->assertNull($venue->lat);
        $this->assertNull($venue->social);
    }

    public function test_the_owners_agreement_is_required_and_errors_speak_spanish(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('store.calcos.difusion.venues.store'), $this->payload(['owner_consent' => null, 'name' => '', 'registrant' => '']))
            ->assertSessionHasErrors([
                'owner_consent' => 'Solo registramos locales cuyo responsable está de acuerdo con la calco.',
                'name' => 'Escribí el nombre del local.',
                'registrant' => 'Contanos si sos el responsable del local o quien pegó la calco.',
            ]);

        $this->assertSame(0, CalcoVenue::query()->count());
    }

    public function test_the_same_shop_registered_twice_is_kept_with_the_same_dedupe_key(): void
    {
        $this->mock(GeoCodeAddressString::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')->andReturn(null));

        $this->actingAs(User::factory()->create())->post(route('store.calcos.difusion.venues.store'), $this->payload());
        $this->actingAs(User::factory()->create())->post(route('store.calcos.difusion.venues.store'), $this->payload(['name' => 'VETERINARIA  San Roque', 'registrant' => 'owner']));

        $this->assertSame(1, CalcoVenue::query()->distinct()->count('dedupe_key'));
        $this->assertSame(2, CalcoVenue::query()->count());
    }

    public function test_the_instructions_page_now_points_to_the_form_and_the_guide(): void
    {
        $this->get(route('store.calcos.instrucciones'))
            ->assertSee(route('store.calcos.difusion.venues.create'), false)
            ->assertSee(route('store.calcos.difusion'), false);
        $this->get(route('store.calcos.index'))->assertSee(route('store.calcos.difusion'), false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'registrant' => 'difusor',
            'name' => 'Veterinaria San Roque',
            'type' => 'veterinaria',
            'address' => 'Av. Colón 1234',
            'city' => 'Mar del Plata',
            'province' => 'Buenos Aires',
            'social' => '@sanroque',
            'calco_reference' => '0123',
            'owner_consent' => '1',
            ...$overrides,
        ];
    }
}
