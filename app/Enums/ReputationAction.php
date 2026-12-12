<?php

namespace App\Enums;

/**
 * Operations a restricted account can't perform. Every gate asks
 * `ReputationGate`, never the level directly.
 */
enum ReputationAction: string
{
    case StartConversation = 'start_conversation';
    case UnlockContact = 'unlock_contact';
    case InviteFamily = 'invite_family';
    case RequestCalcos = 'request_calcos';
    case VoteMatch = 'vote_match';

    public function label(): string
    {
        return match ($this) {
            self::StartConversation => 'Empezar conversaciones nuevas',
            self::UnlockContact => 'Ver datos de contacto de coincidencias',
            self::InviteFamily => 'Sumar personas a la familia de un aviso',
            self::RequestCalcos => 'Pedir archivos de calcos',
            self::VoteMatch => 'Votar coincidencias',
        };
    }
}
