<?php

namespace App\Services\MatchCase;

use App\Models\MatchCase;
use App\Models\MatchCaseParticipant;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use App\Utils\WhatsApp\WhatsappNumber;

/**
 * The first WhatsApp the team sends when a coincidence opens.
 *
 * Both sides get written by hand today, and the message is always the same
 * three things: which case this is, why we think the two pets might be one, and
 * the private link where they answer. Writing it out again per case is how the
 * link gets forgotten, so the moderator gets it pre-filled and only has to
 * press send.
 *
 * It says the coincidence is worth a look and stops there. A score in a first
 * message is read as a verdict — either it raises hopes we cannot back, or a
 * low-looking number talks a family out of opening the photos. The numbers are
 * on the page the link opens, next to the photos that explain them.
 *
 * The link is always the participant's own token url, never the plain case
 * page: it opens the case already identified as them, so the answer is one tap
 * away instead of behind a sign-up. A side whose token was revoked therefore
 * gets no pre-written message at all — there is no link left to send.
 */
class MatchCaseOutreach
{
    public function __construct(private readonly WhatsAppLinkGenerator $links) {}

    /**
     * The wa.me link for one side, message included. Null when there is nothing
     * to open: no phone of theirs, or no live token to point them at.
     */
    public function whatsappLinkFor(MatchCase $matchCase, MatchCaseParticipant $participant): ?string
    {
        $number = WhatsappNumber::from($participant->contact?->mobile ?: $participant->mobile);

        if ($number === '' || ! $participant->hasUsableToken()) {
            return null;
        }

        return $this->links->generateLink($number, $this->messageFor($matchCase, $participant));
    }

    /**
     * The same facts told from each side: the family is offered a pet that may
     * be theirs, whoever has it in transit is offered the family that may be
     * looking for it.
     */
    public function messageFor(MatchCase $matchCase, MatchCaseParticipant $participant): string
    {
        $lostName = trim((string) $matchCase->lostPet?->pet_name) ?: 'la mascota que busca';

        $opening = "Hola {$participant->displayName()}, te escribimos del equipo de Misión Mascota por el caso {$matchCase->reference()}.";

        $body = $participant->role === MatchCaseRole::Found
            ? "La mascota que encontraste puede ser {$lostName}, que una familia está buscando."
            : "Apareció una mascota en tránsito que se parece mucho a {$lostName}.";

        $worthALook = 'Nos parece que vale la pena que le des una mirada.';

        $closing = 'Mirá las fotos y contanos si es o no es, desde este enlace personal: '
            .$participant->tokenUrl()
            .' Si no es, avisanos igual así cerramos el caso. ¡Gracias!';

        return implode(' ', [$opening, $body, $worthALook, $closing]);
    }
}
