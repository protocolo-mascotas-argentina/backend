<?php

namespace App\Services\LocalNetwork;

use App\Models\LocalNetwork;
use App\Models\LocalNetworkMission;
use App\Models\Pet;
use App\Utils\Enums\LocalNetworkMissionStatus;
use App\Utils\Enums\LocalNetworkMissionTemplate;
use Illuminate\Support\Collection;

class GenerateCaseMissions
{
    /**
     * Create the templated missions for a case, skipping the ones it already has.
     * The area names the neighborhood or city only, never a street.
     *
     * @return Collection<int, LocalNetworkMission>
     */
    public function handle(LocalNetwork $network, NetworkSeed $seed): Collection
    {
        $templates = $seed->isLost()
            ? LocalNetworkMissionTemplate::forLostCase()
            : LocalNetworkMissionTemplate::forFoundCase();

        $petName = $this->petName($seed->pet, $seed->isLost());
        $area = $seed->location->zone ?: ($seed->location->city ?: $seed->areaLabel);

        return collect($templates)->map(fn (LocalNetworkMissionTemplate $template): LocalNetworkMission => $network->missions()->firstOrCreate(
            ['pet_id' => $seed->pet->id, 'template' => $template->value],
            [
                'title' => $template->title($petName, $area, $seed->isLost()),
                'body' => $template->body($seed->isLost()),
                'status' => LocalNetworkMissionStatus::Open,
            ],
        ));
    }

    private function petName(Pet $pet, bool $isLost): string
    {
        if (filled($pet->name)) {
            return $pet->name;
        }

        return $isLost ? 'esta mascota' : 'esta mascota encontrada';
    }
}
