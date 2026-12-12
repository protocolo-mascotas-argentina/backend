<?php

namespace App\Enums;

/**
 * Steps a quick sighting goes through after it is sent, counted once per
 * sighting so staff can see where sighters stop following their report.
 */
enum QuickSightingFunnelStep: string
{
    case Submitted = 'submitted';
    case PageOpened = 'page_opened';
    case AccountAsked = 'account_asked';
    case Claimed = 'claimed';
    case ScanFinished = 'scan_finished';
    case ResultsShown = 'results_shown';
    case MatchOpened = 'match_opened';
    case MatchAnswered = 'match_answered';
    case ThisIsIt = 'this_is_it';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Enviados',
            self::PageOpened => 'Abrieron el seguimiento',
            self::AccountAsked => 'Sin cuenta: tocaron ingresar',
            self::Claimed => 'Sin cuenta: ingresaron',
            self::ScanFinished => 'Comparación terminada',
            self::ResultsShown => 'Vieron parecidos',
            self::MatchOpened => 'Abrieron un parecido',
            self::MatchAnswered => 'Respondieron un parecido',
            self::ThisIsIt => 'Dijeron ¡es este!',
        };
    }
}
