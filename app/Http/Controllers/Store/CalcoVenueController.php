<?php

namespace App\Http\Controllers\Store;

use App\Actions\GeoCodeAddressString;
use App\Enums\CalcoVenueRegistrant;
use App\Enums\CalcoVenueType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCalcoVenueRequest;
use App\Models\CalcoVenue;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Registering a shop that shows a calco, by its owner or by the difusor who
 * stuck it there. It is saved straight away; staff only thank, hide or
 * delete afterwards. A failed geocode never blocks the registration.
 */
class CalcoVenueController extends Controller
{
    public function create(Request $request, SEOManager $seoManager): View
    {
        $seoManager->apply('Registrar un local con calco - Misión Mascota');
        $seoManager->noIndex();

        return view('store.calcos.registrar-local', [
            'types' => CalcoVenueType::cases(),
            'registrants' => CalcoVenueRegistrant::cases(),
            'provinces' => array_keys(config('biz.geo.states')),
            'difusor' => $request->user()->calcoDifusor()->first(),
        ]);
    }

    public function store(StoreCalcoVenueRequest $request, GeoCodeAddressString $geocoder): RedirectResponse
    {
        $details = $request->details();

        $venue = CalcoVenue::query()->create([
            ...$details,
            ...$this->coordinates($geocoder, "{$details['address']}, {$details['city']}, {$details['province']}, Argentina"),
            'registered_by' => $request->user()->id,
            'dedupe_key' => CalcoVenue::dedupeKeyFor($details['name'], $details['city']),
            'owner_consent_at' => now(),
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($venue)
            ->withProperties(['type' => 'info', 'registrant' => $venue->registrant->value])
            ->log('registró un local con calco');

        return redirect()->to(route('store.calcos.difusion').'#sumarte')
            ->with('difusion', "¡Gracias! Registramos {$venue->name}. Lo vamos a mencionar en redes para agradecerle.");
    }

    /**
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
