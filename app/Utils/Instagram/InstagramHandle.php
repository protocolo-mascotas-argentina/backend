<?php

namespace App\Utils\Instagram;

/**
 * Instagram handles as people type them: with an "@", pasted as a profile URL,
 * or with trailing punctuation. Everything is reduced to the bare username.
 */
class InstagramHandle
{
    private const PROFILE_URL = 'https://instagram.com/';

    public static function normalize(?string $handle): ?string
    {
        $trimmed = trim((string) $handle);

        if ($trimmed === '') {
            return null;
        }

        if (preg_match('#instagram\.com/([^/?\s]+)#i', $trimmed, $matches)) {
            $trimmed = $matches[1];
        }

        $username = preg_replace('/[^A-Za-z0-9._]/', '', ltrim($trimmed, '@')) ?? '';

        return $username === '' ? null : $username;
    }

    public static function url(?string $handle): ?string
    {
        $username = self::normalize($handle);

        return $username === null ? null : self::PROFILE_URL.$username;
    }
}
