<?php

namespace App\Utils\WhatsApp;

/**
 * Argentine mobiles as WhatsApp wants them: digits only, country code 549, and
 * none of the local prefixes people type.
 */
class WhatsappNumber
{
    public static function from(?string $mobile): string
    {
        if (empty($mobile)) {
            return '';
        }

        $phoneNumber = preg_replace('/[^0-9]/', '', $mobile);

        // Remove only the first leading zero if present
        if (substr($phoneNumber, 0, 1) === '0') {
            $phoneNumber = substr($phoneNumber, 1);
        }

        // If phone starts with 911, remove the 9 and keep only 11
        if (substr($phoneNumber, 0, 3) === '911') {
            $phoneNumber = '11'.substr($phoneNumber, 3);
        }

        if (substr($phoneNumber, 0, 3) !== '549') {
            $phoneNumber = '549'.$phoneNumber;
        }

        return $phoneNumber;
    }
}
