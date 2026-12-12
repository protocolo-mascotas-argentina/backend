<?php

namespace App\Services\MobileApp;

use App\Enums\AppTombstoneKind;
use App\Models\AppCaseSubmission;
use App\Models\AppModerationTombstone;
use App\Utils\Enums\PostStatus;

/**
 * Site attestations for phone keys (mm-mobile docs/trust.md, phase 5): the
 * site signs how many posts a key published here after the e-mail code, and
 * how many of those ended reunited. Phones show it on the key's page and
 * carry it with the key's cases. Signed by the moderation operational key
 * under its root certificate, with a prefix of its own.
 */
class AppTrust
{
    public const int VALID_DAYS = 90;

    public function __construct(private readonly AppModerationKey $key) {}

    /**
     * @return array{verified: int, reunited: int}
     */
    public function counts(string $authorKey): array
    {
        $verified = AppCaseSubmission::query()
            ->where('author_key', $authorKey)
            ->whereNotNull('verified_at')
            ->with('formSubmission.reportable')
            ->get();

        return [
            'verified' => $verified->count(),
            'reunited' => $verified->filter(fn (AppCaseSubmission $s): bool => $s->post()?->status === PostStatus::REUNITED->value)->count(),
        ];
    }

    /**
     * The attestation for a key, or null when there is nothing to vouch for:
     * no verified post, or the key was removed by moderation.
     *
     * @return array{pk: string, verified: int, reunited: int, member: string, t: int, until: int, op: string, sig: string, cert: array{from: int, until: int, sig: string}}|null
     */
    public function attest(string $authorKey): ?array
    {
        $removed = AppModerationTombstone::query()->where('kind', AppTombstoneKind::Author)->where('target', $authorKey)->exists();
        $counts = $this->counts($authorKey);
        if ($removed || $counts['verified'] === 0) {
            return null;
        }

        /** @var array{from: int, until: int, sig: string} $cert */
        $cert = $this->key->cert();
        $op = $this->key->publicKey();
        $issued = now()->getTimestampMs();
        $until = min($cert['until'], now()->addDays(self::VALID_DAYS)->getTimestampMs());
        $member = '';

        return [
            'pk' => $authorKey,
            'verified' => $counts['verified'],
            'reunited' => $counts['reunited'],
            'member' => $member,
            't' => $issued,
            'until' => $until,
            'op' => $op,
            'sig' => $this->key->sign(AppModerationKey::attestationMessage($authorKey, $counts['verified'], $counts['reunited'], $member, $issued, $until, $op)),
            'cert' => $cert,
        ];
    }
}
