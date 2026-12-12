<?php

namespace App\Services\MobileApp;

use RuntimeException;
use SodiumException;

/**
 * The site's operational key for phone moderation. It signs removals
 * (tombstones); phones accept them only under a certificate the root key
 * compiled into the app signed, offline, for a window of time. The root key
 * never reaches the site: rotating means a new seed and a new certificate.
 *
 * Every message is lines joined by "\n", starting with {@see self::PREFIX}:
 *  - certificate: PREFIX, "k", operational key, from ms, until ms
 *  - removal: PREFIX, "x", kind, target, author key or "", reason, issued ms, until ms, operational key
 *  - attestation: see {@see self::attestationMessage()} (the same key signs it, under the same certificate)
 * The app builds the same text (mm-mobile src/lib/moderation.ts).
 */
class AppModerationKey
{
    public const string PREFIX = 'mm-moderation/1';

    public const string ATTEST_PREFIX = 'mm-attest/1';

    public static function certMessage(string $opKey, int $fromMs, int $untilMs): string
    {
        return implode("\n", [self::PREFIX, 'k', $opKey, (string) $fromMs, (string) $untilMs]);
    }

    /**
     * What the site vouches for about a phone key (docs/trust.md, phase 5):
     * ATTEST_PREFIX, key, verified posts, reunited posts, member ("" until
     * phase 6), issued ms, until ms, operational key. A prefix of its own,
     * so an attestation can never pass for a removal.
     */
    public static function attestationMessage(string $key, int $verified, int $reunited, string $member, int $issuedMs, int $untilMs, string $opKey): string
    {
        return implode("\n", [self::ATTEST_PREFIX, $key, (string) $verified, (string) $reunited, $member, (string) $issuedMs, (string) $untilMs, $opKey]);
    }

    public static function tombstoneMessage(string $kind, string $target, ?string $authorKey, string $reason, int $issuedMs, int $untilMs, string $opKey): string
    {
        return implode("\n", [self::PREFIX, 'x', $kind, $target, $authorKey ?? '', $reason, (string) $issuedMs, (string) $untilMs, $opKey]);
    }

    /**
     * A new operational seed, for `app:mobile-moderation-key`.
     *
     * @return array{seed: string, public: string}
     */
    public static function generate(): array
    {
        $seed = random_bytes(SODIUM_CRYPTO_SIGN_SEEDBYTES);
        $pair = sodium_crypto_sign_seed_keypair($seed);

        return ['seed' => AppCaseSignature::toBase64Url($seed), 'public' => AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey($pair))];
    }

    /**
     * True when a seed and a certificate are set and now falls inside the certificate's window.
     */
    public function usable(): bool
    {
        $cert = $this->cert();
        $now = now()->getTimestampMs();

        return $this->secretKey() !== null && $cert !== null && $cert['from'] <= $now && $now <= $cert['until'];
    }

    public function publicKey(): string
    {
        $secret = $this->secretKey() ?? throw new RuntimeException('Moderation key not configured.');

        return AppCaseSignature::toBase64Url(sodium_crypto_sign_publickey_from_secretkey($secret));
    }

    /**
     * @return array{from: int, until: int, sig: string}|null
     */
    public function cert(): ?array
    {
        $parts = explode('.', (string) config('services.mobile_app.moderation_cert'));
        if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1]) || ! preg_match('/^[A-Za-z0-9_-]{86}$/', $parts[2])) {
            return null;
        }

        return ['from' => (int) $parts[0], 'until' => (int) $parts[1], 'sig' => $parts[2]];
    }

    /**
     * Base64url Ed25519 signature of the message.
     */
    public function sign(string $message): string
    {
        $secret = $this->secretKey() ?? throw new RuntimeException('Moderation key not configured.');

        return AppCaseSignature::toBase64Url(sodium_crypto_sign_detached($message, $secret));
    }

    private function secretKey(): ?string
    {
        $seed = AppCaseSignature::fromBase64Url((string) config('services.mobile_app.moderation_key'));
        if ($seed === null || strlen($seed) !== SODIUM_CRYPTO_SIGN_SEEDBYTES) {
            return null;
        }

        try {
            return sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($seed));
        } catch (SodiumException) {
            return null;
        }
    }
}
