<?php

namespace App\Utils\Enums;

/**
 * How much of the IDM a stranger who scans the QR gets to see. The owner picks
 * it, changes it whenever they want, and it never affects the card's validity.
 */
enum CredentialExposure: string
{
    case Publica = 'P';
    case Comunidad = 'C';
    case Apagada = 'O';

    public function label(): string
    {
        return match ($this) {
            self::Publica => 'Pública',
            self::Comunidad => 'Sólo comunidad',
            self::Apagada => 'Apagada',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Publica => 'Cualquiera que escanee el QR ve la ficha y puede pedir tu contacto.',
            self::Comunidad => 'Sólo quien tenga cuenta en Misión Mascota ve la ficha y puede pedir tu contacto.',
            self::Apagada => 'Nadie ve datos: quien escanee sólo puede dejarte un mensaje.',
        };
    }

    /**
     * Whether this visitor may see the pet's identity on the public page.
     */
    public function allowsIdentity(bool $isAuthenticated): bool
    {
        return match ($this) {
            self::Publica => true,
            self::Comunidad => $isAuthenticated,
            self::Apagada => false,
        };
    }
}
