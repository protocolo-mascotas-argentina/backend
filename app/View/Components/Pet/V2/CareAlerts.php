<?php

namespace App\View\Components\Pet\V2;

use App\Models\FoundPet;
use App\Models\Pet;
use App\Utils\Enums\FoundPetCareFlag;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Profile alerts for the extra needs a pet in tránsito carries: offered for
 * adoption, or looking for a new foster home.
 */
class CareAlerts extends Component
{
    /**
     * @var array<int, array{type: string, title: string, message: string, reason: ?string}>
     */
    public array $alerts;

    public function __construct(public Pet $pet, public ?object $postModel = null)
    {
        $post = $postModel instanceof FoundPet ? $postModel : $pet->foundPet;

        $this->alerts = is_null($post) ? [] : array_map(
            fn (FoundPetCareFlag $flag): array => [
                'type' => $flag->alertType(),
                'title' => $flag->alertTitle(),
                'message' => $this->messageFor($flag),
                'reason' => $post->careFlagReason($flag),
            ],
            $post->activeCareFlags()
        );
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.care-alerts');
    }

    private function messageFor(FoundPetCareFlag $flag): string
    {
        return match ($flag) {
            FoundPetCareFlag::Adoption => 'Nadie reclamó a esta mascota y se ofrece en adopción responsable. La publicación sigue activa por si su familia aparece.',
            FoundPetCareFlag::Transit => 'Quien la tiene en tránsito no puede seguir cuidándola y necesita un hogar temporal que la reciba.',
        };
    }
}
