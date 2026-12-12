<?php

namespace App\Utils\Enums;

enum PhoneReportReason: string
{
    case Phishing = 'phishing';
    case Spam = 'spam';
    case Extortion = 'extortion';
    case Scam = 'scam';
    case Impersonation = 'impersonation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Phishing => 'Phishing',
            self::Spam => 'Spam',
            self::Extortion => 'Extorsión',
            self::Scam => 'Estafa',
            self::Impersonation => 'Suplantación de identidad',
            self::Other => 'Otro',
        };
    }

    /**
     * daisyUI badge tone used to colour this reason across admin panels.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Phishing, self::Extortion => 'dui-badge-error',
            self::Scam => 'dui-badge-warning',
            self::Spam => 'dui-badge-info',
            self::Impersonation => 'dui-badge-secondary',
            self::Other => 'dui-badge-ghost',
        };
    }
}
