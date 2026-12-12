<?php

namespace App\Enums;

/**
 * What a package holder told us when we asked whether they printed.
 */
enum CalcoPrintOutcome: string
{
    case Printed = 'printed';
    case NotYet = 'not_yet';
    case WontPrint = 'wont_print';

    public function label(): string
    {
        return match ($this) {
            self::Printed => 'Sí, ya las imprimí',
            self::NotYet => 'Todavía no',
            self::WontPrint => 'No las voy a imprimir',
        };
    }
}
