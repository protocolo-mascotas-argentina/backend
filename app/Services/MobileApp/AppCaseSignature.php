<?php

namespace App\Services\MobileApp;

use SodiumException;

/**
 * Checks what the phone app signs with its Ed25519 key: the same key that
 * signs the case on the phone, so only the phone that sent a case can close
 * its post here. The key is the case's author and nothing more: it never
 * stands for an account.
 *
 * Every message is lines joined by "\n", starting with {@see self::PREFIX},
 * the action, the author key and the time in milliseconds, which must be
 * within {@see self::WINDOW_SECONDS} of ours.
 */
class AppCaseSignature
{
    public const string PREFIX = 'mm-app-case/1';

    public const int WINDOW_SECONDS = 600;

    /**
     * @param  list<string>  $fields  What the action signs after the time.
     */
    public function verify(string $action, string $authorKey, int $timeMs, string $signature, array $fields): bool
    {
        if (abs(now()->getTimestampMs() - $timeMs) > self::WINDOW_SECONDS * 1000) {
            return false;
        }

        $publicKey = self::fromBase64Url($authorKey);
        $rawSignature = self::fromBase64Url($signature);

        if ($publicKey === null || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $rawSignature === null || strlen($rawSignature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached($rawSignature, self::message($action, $authorKey, $timeMs, $fields), $publicKey);
        } catch (SodiumException) {
            return false;
        }
    }

    /**
     * The same message, signed by another key than its author's: a linked
     * phone's account key co-signing what the phone key signed.
     *
     * @param  list<string>  $fields
     */
    public function verifyBy(string $signerKey, string $action, string $authorKey, int $timeMs, string $signature, array $fields): bool
    {
        $publicKey = self::fromBase64Url($signerKey);
        $rawSignature = self::fromBase64Url($signature);

        if ($publicKey === null || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || $rawSignature === null || strlen($rawSignature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached($rawSignature, self::message($action, $authorKey, $timeMs, $fields), $publicKey);
        } catch (SodiumException) {
            return false;
        }
    }

    /**
     * @param  list<string>  $fields
     */
    public static function message(string $action, string $authorKey, int $timeMs, array $fields): string
    {
        return implode("\n", [self::PREFIX, $action, $authorKey, (string) $timeMs, ...$fields]);
    }

    public static function fromBase64Url(string $value): ?string
    {
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            return null;
        }

        $padded = str_pad(strtr($value, '-_', '+/'), (int) ceil(strlen($value) / 4) * 4, '=');
        $decoded = base64_decode($padded, true);

        return $decoded === false ? null : $decoded;
    }

    public static function toBase64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
