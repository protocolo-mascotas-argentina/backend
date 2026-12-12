<?php

namespace App\Utils\Enums;

/**
 * Lifecycle of a coincidence that was whitelisted as worth checking.
 *
 * `Pending` waits for the families to react, `Verifying` means at least one
 * side asked to look deeper, `ReunionPending` is a mutual confirmation waiting
 * for a moderator to finalise it. Everything else is terminal.
 */
enum MatchCaseState: string
{
    case Pending = 'pending';
    case Verifying = 'verifying';
    case ReunionPending = 'reunion_pending';
    case ClosedReunited = 'closed_reunited';
    case Discarded = 'discarded';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de revisión',
            self::Verifying => 'En verificación',
            self::ReunionPending => 'Reencuentro en curso',
            self::ClosedReunited => 'Reencuentro confirmado',
            self::Discarded => 'Descartada',
            self::Expired => 'Vencida',
            self::Cancelled => 'Cancelada',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Pending => 'Avisamos a las dos familias y esperamos su respuesta.',
            self::Verifying => 'Las familias están intercambiando datos para confirmar si es la misma mascota.',
            self::ReunionPending => 'Ambas partes confirmaron. Un moderador está cerrando el reencuentro.',
            self::ClosedReunited => 'Se confirmó el reencuentro y se cerraron las publicaciones.',
            self::Discarded => 'Al menos una de las partes indicó que no es la misma mascota.',
            self::Expired => 'Pasó el plazo sin respuesta de las familias.',
            self::Cancelled => 'Un moderador dio de baja esta coincidencia.',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'dui-badge-warning',
            self::Verifying => 'dui-badge-info',
            self::ReunionPending => 'dui-badge-primary',
            self::ClosedReunited => 'dui-badge-success',
            self::Discarded, self::Cancelled => 'dui-badge-ghost',
            self::Expired => 'dui-badge-ghost',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Verifying, self::ReunionPending], true);
    }

    public function isTerminal(): bool
    {
        return ! $this->isOpen();
    }

    /**
     * @return array<int, self>
     */
    public static function openCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $state): bool => $state->isOpen()));
    }
}
