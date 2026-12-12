<?php

namespace App\Enums;

/**
 * Where one gathering's invitation to share a case on Instagram stands.
 */
enum InstagramCollaboratorStatus: string
{
    /**
     * Chosen on the preview; the post has not gone out yet.
     */
    case Planned = 'planned';

    /**
     * Sent with the post; Instagram waits for them to accept in the app.
     */
    case Pending = 'pending';

    case Accepted = 'accepted';

    case Declined = 'declined';

    /**
     * Meta refused the account (missing, private) and the post went out without it.
     */
    case Rejected = 'rejected';

    /**
     * The post never went out, or the gathering stopped collaborating before it did.
     */
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Por enviar',
            self::Pending => 'Sin aceptar',
            self::Accepted => 'Aceptó',
            self::Declined => 'Rechazó',
            self::Rejected => 'Cuenta inválida',
            self::Cancelled => 'No se envió',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Planned, self::Pending => 'dui-badge-warning',
            self::Accepted => 'dui-badge-success',
            self::Declined, self::Rejected => 'dui-badge-error',
            self::Cancelled => 'dui-badge-ghost',
        };
    }

    /**
     * Invitations that cost the gathering a decision, for the caps.
     *
     * @return list<self>
     */
    public static function counted(): array
    {
        return [self::Planned, self::Pending, self::Accepted, self::Declined];
    }
}
