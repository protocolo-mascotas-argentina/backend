<?php

namespace App\Services\Inbox;

use App\Models\Message;

/**
 * Spots the shapes of the classic lost-pet scam: a stranger who "has" the pet
 * and wants a transfer first. Flagged messages are still delivered; the flags
 * only drive a warning for the reader and a highlight for moderators.
 */
class MessageRiskDetector
{
    private const LINK_PATTERN = '/\b(https?:\/\/|www\.)\S+|\b[a-z0-9-]+\.(com|ar|net|org|io|me|ly|link)(\/\S*)?\b/iu';

    private const PAYMENT_PATTERN = '/\b(cbu|cvu|alias|transfer\w*|deposit\w*|pago\w*|recompensa|rescate|se[ñn]a|adelanto|giro)\b|\b\d{22}\b/iu';

    /**
     * @return array<int, string>
     */
    public function flagsFor(string $body): array
    {
        $flags = [];

        if (preg_match(self::LINK_PATTERN, $body) === 1) {
            $flags[] = Message::FLAG_LINK;
        }

        if (preg_match(self::PAYMENT_PATTERN, $body) === 1) {
            $flags[] = Message::FLAG_PAYMENT;
        }

        return $flags;
    }
}
