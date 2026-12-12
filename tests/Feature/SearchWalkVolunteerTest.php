<?php

namespace Tests\Feature;

use App\Actions\GeoCodeAddressString;
use App\Http\Controllers\SearchWalkVolunteerController;
use App\Http\Requests\StoreSearchWalkVolunteerRequest;
use App\Models\Location;
use App\Models\SearchWalkVolunteer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

#[CoversClass(SearchWalkVolunteerController::class)]
#[CoversClass(StoreSearchWalkVolunteerRequest::class)]
class SearchWalkVolunteerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_are_sent_to_log_in_and_brought_back_to_the_form(): void
    {
        $this->get(route('search-walks.volunteer.join'))->assertRedirect(route('login'));
        $this->post(route('search-walks.volunteer.store'), $this->form())->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('search-walks.volunteer.join'))
            ->assertRedirect(route('search-walks.index').'#sumarte');
    }

    public function test_unverified_accounts_cannot_join(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('search-walks.volunteer.store'), $this->form())
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseMissing('search_walk_volunteers', ['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('search-walks.index'))
            ->assertSee('Verificá tu email para sumarte a las caminatas.');
    }

    public function test_a_neighbour_joins_with_a_barrio_and_it_is_geocoded_and_logged(): void
    {
        $this->geocodesTo(['lat' => -34.598, 'lng' => -58.441, 'formatted_address' => 'Villa Crespo, CABA, Argentina'], 'Villa Crespo, CABA, Argentina');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('search-walks.volunteer.store'), $this->form())
            ->assertRedirect(route('search-walks.index').'#sumarte')
            ->assertSessionHas('search_walks');

        $volunteer = $user->searchWalkVolunteer()->with('location')->firstOrFail();
        $this->assertSame('1155550000', $volunteer->phone);
        $this->assertNotNull($volunteer->opted_in_at);
        $this->assertSame(['Villa Crespo', 'CABA'], [$volunteer->location->zone, $volunteer->location->city]);
        $this->assertEqualsWithDelta(-34.598, $volunteer->location->lat, 0.0001);
        $this->assertTrue(Activity::query()->where('causer_id', $user->id)->where('description', 'se sumó como vecino a las caminatas solidarias')->exists());

        $this->actingAs($user)
            ->get(route('search-walks.index'))
            ->assertSee('value="Villa Crespo"', false)
            ->assertSee('dejar de participar');
    }

    public function test_a_barrio_that_does_not_geocode_still_joins_without_coordinates(): void
    {
        $this->geocodesTo(['lat' => 0, 'lng' => 0, 'accuracy' => 'result_not_found']);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('search-walks.volunteer.store'), $this->form())->assertSessionHasNoErrors();

        $location = $user->searchWalkVolunteer()->firstOrFail()->location;
        $this->assertNull($location->lat);
        $this->assertNull($location->lng);
    }

    public function test_a_geocoder_failure_does_not_block_the_signup(): void
    {
        $this->mock(GeoCodeAddressString::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')->andThrow(new RuntimeException('quota')));
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('search-walks.volunteer.store'), $this->form())->assertSessionHasNoErrors();

        $this->assertFalse($user->searchWalkVolunteer()->firstOrFail()->location->hasCoordinates());
    }

    public function test_updating_keeps_the_first_date_and_the_same_location_row(): void
    {
        $this->geocodesTo(['lat' => -34.6, 'lng' => -58.4]);
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('search-walks.volunteer.store'), $this->form());
        $first = $user->searchWalkVolunteer()->firstOrFail();
        $first->update(['opted_in_at' => now()->subWeek()]);

        $this->actingAs($user)
            ->post(route('search-walks.volunteer.store'), $this->form(['zone' => 'Almagro', 'phone' => '']))
            ->assertSessionHas('search_walks', 'Listo, actualizamos tus datos para las caminatas.');

        $volunteer = $user->searchWalkVolunteer()->with('location')->firstOrFail();
        $this->assertSame(1, SearchWalkVolunteer::query()->where('user_id', $user->id)->count());
        $this->assertSame($first->location_id, $volunteer->location_id);
        $this->assertSame('Almagro', $volunteer->location->zone);
        $this->assertNull($volunteer->phone);
        $this->assertTrue($volunteer->opted_in_at->isSameDay(now()->subWeek()));
    }

    public function test_leaving_deletes_the_signup_and_its_place_and_is_logged(): void
    {
        $user = User::factory()->create();
        $volunteer = SearchWalkVolunteer::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->delete(route('search-walks.volunteer.destroy'))
            ->assertRedirect(route('search-walks.index').'#sumarte');

        $this->assertModelMissing($volunteer);
        $this->assertNull(Location::query()->find($volunteer->location_id));
        $this->assertTrue(Activity::query()->where('causer_id', $user->id)->where('description', 'dejó las caminatas solidarias como vecino')->exists());
    }

    public function test_barrio_and_localidad_are_required_and_the_phone_is_checked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('search-walks.volunteer.store'), ['zone' => '', 'city' => '', 'phone' => 'llamame'])
            ->assertSessionHasErrors(['zone', 'city', 'phone']);

        $this->assertDatabaseMissing('search_walk_volunteers', ['user_id' => $user->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return ['zone' => 'Villa Crespo', 'city' => 'CABA', 'phone' => '1155550000', ...$overrides];
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function geocodesTo(array $result, ?string $address = null): void
    {
        $this->mock(GeoCodeAddressString::class, function (MockInterface $mock) use ($result, $address): void {
            $expectation = $mock->shouldReceive('execute')->andReturn($result);

            if ($address !== null) {
                $expectation->with($address);
            }
        });
    }
}
