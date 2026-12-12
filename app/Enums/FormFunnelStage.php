<?php

namespace App\Enums;

/**
 * The moments of a lost or found form that the funnel counts. Opened,
 * submitted and the quick form's review steps are written by the server; the
 * rest arrive from the browser.
 */
enum FormFunnelStage: string
{
    case Opened = 'opened';
    case Resumed = 'resumed';
    case StepReached = 'step_reached';
    case StepBlocked = 'step_blocked';
    case Submitted = 'submitted';

    /** The quick form's photo check asked for help (first attempt). */
    case CheckFailed = 'check_failed';

    /** The family answered the help card (second attempt). */
    case SecondTry = 'second_try';

    /** The photo check could not run (AI down or slow) and the post went out anyway. */
    case CheckSkipped = 'check_skipped';

    /** The quick form asked "¿ya publicaste a…?". */
    case Duplicate = 'duplicate';

    /** The family left the quick form for the full wizard. */
    case ToWizard = 'to_wizard';

    /** A guest's filled form was kept and they were sent to log in or sign up elsewhere (Google, the login page). */
    case SentToAuth = 'sent_to_auth';

    /** A guest created their account from the quick form itself. */
    case Registered = 'registered';

    /** A guest's draft was handed to the account they logged in or signed up with. */
    case Claimed = 'claimed';

    /** The account that published confirmed its e-mail. */
    case Verified = 'verified';

    /**
     * Stages the browser may report. Opened and submitted are only ever
     * recorded server-side, so a page cannot claim a form it never sent.
     *
     * @return list<self>
     */
    public static function reportable(): array
    {
        return [self::Resumed, self::StepReached, self::StepBlocked];
    }

    /**
     * What happened around the quick form, written by the server, in the
     * order the admin page lists it. The photo check stages are kept for the
     * rows written while it ran before publishing; it now runs afterwards.
     *
     * @return list<self>
     */
    public static function quickReview(): array
    {
        return [
            self::SentToAuth, self::Registered, self::Claimed, self::Verified,
            self::Duplicate, self::ToWizard,
            self::CheckFailed, self::SecondTry, self::CheckSkipped,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Opened => 'Abiertos',
            self::Resumed => 'Retomaron un borrador',
            self::StepReached => 'Llegaron al paso',
            self::StepBlocked => 'Frenados en el paso',
            self::Submitted => 'Publicados',
            self::CheckFailed => 'Pedimos ayuda con las fotos',
            self::SecondTry => 'Completaron la ayuda',
            self::CheckSkipped => 'Sin revisión (IA caída)',
            self::Duplicate => 'Posible aviso repetido',
            self::ToWizard => 'Pasaron al formulario completo',
            self::SentToAuth => 'Fueron a entrar o registrarse',
            self::Registered => 'Crearon la cuenta en el formulario',
            self::Claimed => 'Entraron con su cuenta',
            self::Verified => 'Confirmaron el e-mail',
        };
    }
}
