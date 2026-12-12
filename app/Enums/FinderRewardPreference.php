<?php

namespace App\Enums;

/**
 * How whoever is holding or spotted a pet would like to be thanked under the
 * platform's reward programme. Private to the team: unlike a lost post's offer,
 * it is never shown publicly. Backed by the single-letter codes the found form
 * has always sent.
 */
enum FinderRewardPreference: string
{
    case Mention = 'A';
    case CashNow = 'B';
    case OnReunion = 'C';

    public function label(): string
    {
        return match ($this) {
            self::Mention => 'Mención especial',
            self::CashNow => 'Recompensa en efectivo ahora',
            self::OnReunion => 'Recompensa al reencuentro',
        };
    }
}
