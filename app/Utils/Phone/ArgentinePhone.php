<?php

namespace App\Utils\Phone;

/**
 * An Argentine number read back the way people say it: 11 2345-6789 or
 * 351 555-1234, without the country code, the mobile 9, the 0 or the 15
 * people type. The quick form does the same in the browser
 * (formatArgentinePhone), so the family sees one spelling everywhere.
 */
class ArgentinePhone
{
    public static function display(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '54')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '9') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }

        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '11') && substr($digits, 2, 2) === '15') {
            $digits = '11'.substr($digits, 4);
        }

        if (strlen($digits) === 12 && substr($digits, 3, 2) === '15') {
            $digits = substr($digits, 0, 3).substr($digits, 5);
        }

        if (strlen($digits) !== 10) {
            return null;
        }

        if (str_starts_with($digits, '11')) {
            return '11 '.substr($digits, 2, 4).'-'.substr($digits, 6);
        }

        return substr($digits, 0, 3).' '.substr($digits, 3, 3).'-'.substr($digits, 6);
    }
}
