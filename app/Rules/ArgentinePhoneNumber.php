<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A phone a family types: digits and the usual separators, from the area
 * code and number (10 digits) up to the international form with 54 and the
 * mobile 9 (13).
 */
class ArgentinePhoneNumber implements ValidationRule
{
    private const DIGITS_MIN = 10;

    private const DIGITS_MAX = 13;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\+?[\d\s().-]+$/', $value)) {
            $fail('Escribí sólo el número, con código de área.');

            return;
        }

        $digits = strlen((string) preg_replace('/\D/', '', $value));

        if ($digits < self::DIGITS_MIN || $digits > self::DIGITS_MAX) {
            $fail('Escribí el número completo, con código de área (por ejemplo 11 2345 6789).');
        }
    }
}
