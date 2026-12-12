<?php

namespace App\Utils\Enums;

enum MatchCaseDecision: string
{
    case None = 'none';
    case Discard = 'discard';
    case Verify = 'verify';
    case Confirm = 'confirm';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sin responder',
            self::Discard => 'Descartó',
            self::Verify => 'Quiere verificar',
            self::Confirm => 'Confirmó',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::None => 'dui-badge-ghost',
            self::Discard => 'dui-badge-error',
            self::Verify => 'dui-badge-info',
            self::Confirm => 'dui-badge-success',
        };
    }

    /**
     * Decisions a participant may record, i.e. everything but the initial state.
     *
     * @return array<int, self>
     */
    public static function actionable(): array
    {
        return [self::Discard, self::Verify, self::Confirm];
    }
}
