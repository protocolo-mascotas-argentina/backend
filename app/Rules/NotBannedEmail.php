<?php

namespace App\Rules;

use App\Enums\BannedIdentifierType;
use App\Services\Bans\BanList;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Refuses an email on the ban list with the same generic message for every
 * case, so nobody learns which address was caught. The attempt is reported
 * to the team.
 */
class NotBannedEmail implements ValidationRule
{
    public const string MESSAGE = 'No pudimos continuar con este email. Si creés que es un error, escribinos.';

    /**
     * @param  string  $channel  Where the attempt happened, for the report.
     * @param  string|null  $ignore  The account's current email: keeping it is never blocked.
     */
    public function __construct(private string $channel, private ?string $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ($this->ignore !== null && BanList::normalizeEmail($value) === BanList::normalizeEmail($this->ignore))) {
            return;
        }

        $banList = app(BanList::class);

        if (! $banList->blocks(BannedIdentifierType::Email, $value)) {
            return;
        }

        $banList->reportBlockedAttempt($this->channel, $value, request()->ip());

        $fail(self::MESSAGE);
    }
}
