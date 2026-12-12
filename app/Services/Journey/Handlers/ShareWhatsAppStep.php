<?php

namespace App\Services\Journey\Handlers;

use App\Contracts\JourneyStepHandler;
use App\Models\FoundPet;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;

/**
 * "Compartí el aviso por WhatsApp". Nothing observable comes back from a share,
 * so this one is always ticked by hand; the handler exists to build the share
 * link with the case already written into the message — which reads the other
 * way round for someone holding a pet than for someone searching for one.
 */
class ShareWhatsAppStep implements JourneyStepHandler
{
    public function __construct(private WhatsAppLinkGenerator $linkGenerator) {}

    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string
    {
        $pet = $progress->pet;

        if ($pet === null) {
            return null;
        }

        return $this->linkGenerator->generateLink('', $this->message($progress));
    }

    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool
    {
        return false;
    }

    private function message(JourneyProgress $progress): string
    {
        $pet = $progress->pet;
        $url = route('pet.profile', $pet->id);

        if ($pet->getCasePost() instanceof FoundPet) {
            return "Encontramos una mascota y estamos buscando a su familia. Si la reconocés o sabés de quién es, avisá por acá: {$url}";
        }

        $name = $pet->name ?: 'una mascota';

        return "Estamos buscando a {$name}. Si la ves, avisá por acá: {$url}";
    }
}
