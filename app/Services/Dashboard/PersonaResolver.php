<?php

namespace App\Services\Dashboard;

use App\Enums\DashboardPersona;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;

class PersonaResolver
{
    /**
     * Personas a user may switch to, in display order.
     *
     * @return array<int, DashboardPersona>
     */
    public function availableFor(User $user): array
    {
        $key = 'dashboard.personas.'.$user->getKey();
        $attributes = request()->attributes;

        if (! $attributes->has($key)) {
            $attributes->set($key, $this->computeAvailableFor($user));
        }

        return $attributes->get($key);
    }

    /**
     * The controller, the layout composer and the menu all ask this during one
     * page view, so availableFor() works it out once per request.
     *
     * @return array<int, DashboardPersona>
     */
    private function computeAvailableFor(User $user): array
    {
        if ($user->hasRole('root')) {
            return [
                DashboardPersona::Root,
                DashboardPersona::Moderator,
                DashboardPersona::Family,
                DashboardPersona::Transit,
                DashboardPersona::Newcomer,
            ];
        }

        $personas = [];

        if ($user->hasRole(['admin', 'moderator', 'support'])) {
            $personas[] = DashboardPersona::Moderator;
        }

        if ($this->hasActiveLostPets($user)) {
            $personas[] = DashboardPersona::Family;
        }

        if ($this->hasActiveFoundPets($user)) {
            $personas[] = DashboardPersona::Transit;
        }

        $personas[] = DashboardPersona::Newcomer;

        return $personas;
    }

    /**
     * Default persona for the user, optionally overridden by an explicit request.
     */
    public function resolve(User $user, ?string $requested = null): DashboardPersona
    {
        $available = $this->availableFor($user);

        if ($requested !== null) {
            $persona = DashboardPersona::tryFrom($requested);

            if ($persona !== null && in_array($persona, $available, true)) {
                return $persona;
            }
        }

        return $available[0];
    }

    protected function hasActiveLostPets(User $user): bool
    {
        return LostPet::query()->managedBy($user)->where('status', PostStatus::ACTIVE->value)->exists();
    }

    protected function hasActiveFoundPets(User $user): bool
    {
        return FoundPet::query()->managedBy($user)->where('status', PostStatus::ACTIVE->value)->exists();
    }
}
