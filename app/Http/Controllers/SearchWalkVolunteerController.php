<?php

namespace App\Http\Controllers;

use App\Actions\GeoCodeAddressString;
use App\Http\Requests\StoreSearchWalkVolunteerRequest;
use App\Models\Location;
use App\Models\SearchWalkVolunteer;
use App\Services\SearchWalks\SearchWalkLetter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Neighbours without a case join the caminatas solidarias of their zone. We
 * keep a barrio and a localidad, never a home address; leaving deletes it.
 */
class SearchWalkVolunteerController extends Controller
{
    /**
     * Guests land here from the landing: the auth middleware sends them to log
     * in and brings them back to the form.
     */
    public function join(): RedirectResponse
    {
        return redirect()->to(route('search-walks.index').'#sumarte');
    }

    public function store(StoreSearchWalkVolunteerRequest $request, GeoCodeAddressString $geocoder): RedirectResponse
    {
        $user = $request->user();
        $volunteer = $user->searchWalkVolunteer()->first();
        $zone = trim($request->validated('zone'));
        $city = trim($request->validated('city'));

        $location = $volunteer?->location ?? new Location(['title' => 'Caminatas solidarias', 'country' => 'Argentina', 'state' => '']);
        $location->fill(['zone' => $zone, 'city' => $city, ...$this->coordinates($geocoder, "{$zone}, {$city}, Argentina")])->save();

        SearchWalkVolunteer::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'location_id' => $location->id,
                'phone' => $request->validated('phone'),
                'opted_in_at' => $volunteer?->opted_in_at ?? now(),
            ],
        );

        if ($volunteer === null) {
            activity()
                ->causedBy($user)
                ->withProperties(array_filter(['type' => 'info', 'letter_ref' => $request->session()->pull(SearchWalkLetter::REF_SESSION_KEY)]))
                ->log('se sumó como vecino a las caminatas solidarias');
        }

        return redirect()->to(route('search-walks.index').'#sumarte')->with('search_walks', $volunteer === null
            ? 'Listo, te tenemos en cuenta para las caminatas de tu zona. El equipo te va a contactar para coordinar.'
            : 'Listo, actualizamos tus datos para las caminatas.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $volunteer = $request->user()->searchWalkVolunteer()->first();

        if ($volunteer !== null) {
            $volunteer->location()->delete();
            $volunteer->delete();

            activity()
                ->causedBy($request->user())
                ->withProperties(['type' => 'info'])
                ->log('dejó las caminatas solidarias como vecino');
        }

        return redirect()->to(route('search-walks.index').'#sumarte')
            ->with('search_walks', 'Listo, ya no te contamos para las caminatas solidarias.');
    }

    /**
     * A barrio that does not geocode still groups by its name, so a failure
     * leaves the coordinates empty instead of blocking the sign-up.
     *
     * @return array{lat: ?float, lng: ?float, formatted_address: ?string}
     */
    private function coordinates(GeoCodeAddressString $geocoder, string $address): array
    {
        try {
            $result = $geocoder->execute($address);
        } catch (Throwable $exception) {
            report($exception);
            $result = null;
        }

        $lat = (float) data_get($result, 'lat', 0);
        $lng = (float) data_get($result, 'lng', 0);

        if ($lat === 0.0 || $lng === 0.0) {
            return ['lat' => null, 'lng' => null, 'formatted_address' => null];
        }

        return ['lat' => $lat, 'lng' => $lng, 'formatted_address' => data_get($result, 'formatted_address')];
    }
}
