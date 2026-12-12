<?php

namespace App\View\Components\Credential;

use App\Models\PetCredential;
use App\Utils\Enums\CredentialExposure;
use App\Utils\Enums\CredentialStatus;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * One documented pet, with everything its family can do to it.
 *
 * The dates are read here rather than in the template: a card that has to
 * explain grace periods in Blade ends up explaining them badly.
 */
class PetCard extends Component
{
    public CredentialStatus $status;

    /** @var array<int, CredentialExposure> */
    public array $exposures;

    public function __construct(public PetCredential $credential)
    {
        $this->status = $credential->effectiveStatus();
        $this->exposures = CredentialExposure::cases();
    }

    /**
     * The line under the name: where this document stands in time.
     */
    public function validityLine(): string
    {
        $expiry = $this->credential->expires_at;

        if ($this->status === CredentialStatus::Revoked) {
            return 'Documento anulado.';
        }

        if ($expiry === null) {
            return 'Sin vencimiento.';
        }

        return match ($this->status) {
            CredentialStatus::Active => 'Vigente hasta el '.$expiry->format('d/m/Y').' ('.$expiry->diffForHumans(['syntax' => 1, 'parts' => 1]).').',
            CredentialStatus::Grace => 'Venció el '.$expiry->format('d/m/Y').'. La ficha sigue online hasta el '
                .$this->credential->graceEndsAt()?->format('d/m/Y').', y renovando ahora la vigencia continúa sin perder días.',
            default => 'Venció el '.$expiry->format('d/m/Y').'. La ficha ya no muestra los datos de la mascota.',
        };
    }

    /**
     * Whether this card is the reason the family opened the page.
     */
    public function needsAttention(): bool
    {
        return $this->status === CredentialStatus::Grace || $this->status === CredentialStatus::Expired;
    }

    public function render(): View
    {
        return view('components.credential.pet-card');
    }
}
