<?php

namespace App\Services\LocalNetwork;

use App\Models\LocalNetwork;
use App\Models\User;
use App\Utils\Enums\LocalNetworkMemberRole;
use App\Utils\Enums\LocalNetworkMemberStatus;
use App\Utils\Enums\LocalNetworkOrigin;
use App\Utils\Enums\LocalNetworkStatus;
use Illuminate\Support\Facades\DB;

class SeedNetworkFromCase
{
    public function __construct(private GenerateCaseMissions $missions) {}

    /**
     * Put a case in a network: the open network already covering it, or a new
     * one built from the seed. Owner networks wait in formation for staff
     * approval, but their mission is live from the start.
     */
    public function handle(NetworkSeed $seed, User $actor, LocalNetworkOrigin $origin): LocalNetwork
    {
        return DB::transaction(function () use ($seed, $actor, $origin): LocalNetwork {
            $network = $seed->coveringNetwork ?? LocalNetwork::query()->create([
                'name' => $seed->name,
                'description' => $seed->isLost()
                    ? "Vecinos de {$seed->areaLabel} que se organizan para ayudar a encontrar mascotas perdidas de la zona."
                    : "Vecinos de {$seed->areaLabel} que se organizan para ayudar a mascotas encontradas a volver con su familia.",
                'area_label' => $seed->areaLabel,
                'zone_id' => $seed->zone?->id,
                'center_lat' => $seed->lat,
                'center_lng' => $seed->lng,
                'radius_km' => $seed->radiusKm,
                'status' => $origin === LocalNetworkOrigin::Admin ? LocalNetworkStatus::Active : LocalNetworkStatus::Forming,
                'origin' => $origin,
                'primary_lost_pet_id' => $seed->isLost() ? $seed->post->id : null,
                'created_by' => $actor->id,
            ]);

            $case = $network->cases()->firstOrCreate(
                ['pet_id' => $seed->pet->id],
                ['added_by' => $actor->id],
            );

            if ($case->wasRecentlyCreated) {
                $this->missions->handle($network, $seed);
            }

            if ($origin === LocalNetworkOrigin::Owner && $seed->ownerId() === $actor->id) {
                $network->members()->firstOrCreate(
                    ['user_id' => $actor->id],
                    [
                        'role' => LocalNetworkMemberRole::Initiator,
                        'status' => $actor->hasVerifiedEmail() ? LocalNetworkMemberStatus::Active : LocalNetworkMemberStatus::Pending,
                        'joined_at' => now(),
                    ],
                );
            }

            activity()
                ->performedOn($network)
                ->causedBy($actor)
                ->withProperties(['pet_id' => $seed->pet->id, 'origin' => $origin->value, 'created' => $network->wasRecentlyCreated])
                ->log($network->wasRecentlyCreated ? 'creó una Red Local desde un caso' : 'sumó un caso a una Red Local');

            return $network;
        });
    }
}
