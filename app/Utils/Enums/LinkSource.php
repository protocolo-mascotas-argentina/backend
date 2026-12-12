<?php

namespace App\Utils\Enums;

/**
 * Who put an external link on a post. Moderators judge an unverified url very
 * differently depending on whether the owner typed it or an import produced it.
 */
enum LinkSource: string
{
    case FORM = 'F';
    case OWNER = 'O';
    case STAFF = 'S';
    case IMPORT = 'I';

    public function label(): string
    {
        return match ($this) {
            self::FORM => 'Formulario',
            self::OWNER => 'Dueño del aviso',
            self::STAFF => 'Equipo',
            self::IMPORT => 'Importación',
        };
    }
}
