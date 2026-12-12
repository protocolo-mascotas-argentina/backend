<?php

namespace App\Services\LocalNetwork;

use App\Models\LocalNetwork;
use App\Models\Pet;
use App\Services\Sponsors\ZoneResolver;
use App\Utils\Enums\LocalNetworkStatus;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\ZoneType;

class ResolveNetworkSeed
{
    public function __construct(private ZoneResolver $zoneResolver) {}

    /**
     * Work out a network for an active lost or found case. Sightings never seed
     * a network: nobody stands behind them to coordinate.
     *
     * @throws NetworkSeedException
     */
    public function handle(Pet $pet): NetworkSeed
    {
        $post = $pet->lostPet ?? $pet->foundPet;

        if ($post === null) {
            throw new NetworkSeedException('Solo los casos de mascotas perdidas o encontradas pueden iniciar una Red Local.');
        }

        if ($post->status !== PostStatus::ACTIVE->value) {
            throw new NetworkSeedException('El caso tiene que estar activo para iniciar una Red Local.');
        }

        $location = $post->location;

        if ($location === null || ! $location->hasCoordinates()) {
            throw new NetworkSeedException('El caso no tiene una ubicación con coordenadas, así que no podemos calcular la zona.');
        }

        $zone = $this->zoneResolver->resolveForLocation($location);
        $areaLabel = $zone !== null ? $zone->name : ($location->zone ?: ($location->city ?: 'tu zona'));
        $radiusByZoneType = config('biz.local_network.radius_km_by_zone_type');
        $radiusKm = (int) ($zone?->type instanceof ZoneType
            ? ($radiusByZoneType[$zone->type->value] ?? config('biz.local_network.default_radius_km'))
            : config('biz.local_network.default_radius_km'));
        $lat = (float) $location->lat;
        $lng = (float) $location->lng;

        return new NetworkSeed(
            pet: $pet,
            post: $post,
            location: $location,
            zone: $zone,
            name: "Red Local {$areaLabel}",
            areaLabel: $areaLabel,
            lat: $lat,
            lng: $lng,
            radiusKm: $radiusKm,
            coveringNetwork: $this->coveringNetwork($lat, $lng),
        );
    }

    /**
     * The closest open network whose circle already contains the point.
     */
    public function coveringNetwork(float $lat, float $lng): ?LocalNetwork
    {
        return LocalNetwork::query()
            ->whereIn('status', [LocalNetworkStatus::Forming->value, LocalNetworkStatus::Active->value])
            ->get()
            ->map(fn (LocalNetwork $network): array => [
                'network' => $network,
                'distance' => Distance::km($lat, $lng, $network->center_lat, $network->center_lng),
            ])
            ->filter(fn (array $row): bool => $row['distance'] <= $row['network']->radius_km)
            ->sortBy([
                fn (array $a, array $b): int => ($b['network']->status === LocalNetworkStatus::Active) <=> ($a['network']->status === LocalNetworkStatus::Active),
                fn (array $a, array $b): int => $a['distance'] <=> $b['distance'],
            ])
            ->first()['network'] ?? null;
    }
}
