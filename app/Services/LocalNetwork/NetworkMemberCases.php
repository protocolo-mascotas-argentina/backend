<?php

namespace App\Services\LocalNetwork;

use App\Models\FoundPet;
use App\Models\LocalNetwork;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Support\Collection;

class NetworkMemberCases
{
    /**
     * Public, non-sensitive case codes (MMN) of the network's confirmed members.
     *
     * @return Collection<int, array{mmn: int, name: ?string, type: string, url: string}>
     */
    public function handle(LocalNetwork $network): Collection
    {
        $memberIds = $network->members()
            ->where('status', 'active')
            ->pluck('user_id')
            ->all();

        if (empty($memberIds)) {
            return collect();
        }

        $cases = collect();

        foreach ($this->postModels() as $type => $modelClass) {
            $modelClass::query()
                ->whereIn('user_id', $memberIds)
                ->where('status', PostStatus::ACTIVE->value)
                ->with('petable')
                ->get()
                ->each(function ($post) use ($cases, $type): void {
                    $pet = $post->petable;

                    if ($pet === null) {
                        return;
                    }

                    $cases->put($pet->id, [
                        'mmn' => $pet->id,
                        'name' => $pet->name,
                        'type' => $type,
                        'url' => route('pet.profile', $pet),
                    ]);
                });
        }

        return $cases->values();
    }

    /**
     * @return array<string, class-string>
     */
    protected function postModels(): array
    {
        return [
            'lost' => LostPet::class,
            'found' => FoundPet::class,
            'seen' => SeenPet::class,
        ];
    }
}
