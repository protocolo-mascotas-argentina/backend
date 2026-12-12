<?php

namespace App\Services\MobileApp;

use App\Models\AppRelayKnock;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use SodiumException;

/**
 * Store and forward for the phone app's knocks (mm-mobile `lib/knocks.ts`).
 * A knock is `['k', 1, case, re, t, au, box]` signed with the sender's phone
 * key: `re` null goes to the case author, otherwise it is the author's reply
 * to that key. Phones normally pass knocks hand to hand; with the relay on, a
 * phone also uploads its own and fetches those meant for it, so a finder and
 * an owner who never share a sync still reach each other.
 *
 * The site keeps the tuple byte for byte and checks only what it can without
 * reading the box: its shape, its clock, its signature and the same caps the
 * phones apply. Every phone checks the knock again on arrival.
 */
class KnockRelay
{
    public const int TTL_DAYS = 60;

    public const int MAX_KNOCKS_PER_SENDER = 20;

    public const int MAX_REPLIES_PER_SENDER = 200;

    public const int MAX_PER_TARGET = 5;

    public const int MAX_BOX = 1200;

    public const int BOX_OVERHEAD = 60;

    public const int PAGE = 100;

    public const string STORED = 'stored';

    public const string DUPLICATE = 'duplicate';

    public const string REJECTED = 'rejected';

    private const string ULID = '/^[0-9A-HJKMNP-TV-Z]{26}$/';

    private const string KEY = '/^[A-Za-z0-9_-]{43}$/';

    private const int FUTURE_MS = 86_400_000;

    /**
     * Checks one knock and keeps it.
     *
     * @return self::STORED|self::DUPLICATE|self::REJECTED
     */
    public function accept(string $tuple, string $signature): string
    {
        $knock = $this->parse($tuple, $signature);

        if ($knock === null) {
            return self::REJECTED;
        }

        if (AppRelayKnock::query()->where('knock_key', $knock['knock_key'])->exists()) {
            return self::DUPLICATE;
        }

        if (! $this->withinCaps($knock)) {
            return self::REJECTED;
        }

        try {
            AppRelayKnock::query()->create([
                ...$knock,
                'tuple' => $tuple,
                'signature' => $signature,
                'expires_at' => Carbon::createFromTimestampMs($knock['sent_at_ms'], date_default_timezone_get())->addDays(self::TTL_DAYS),
            ]);
        } catch (QueryException) {
            return self::DUPLICATE; // the same knock sent twice at once
        }

        return self::STORED;
    }

    /**
     * Knocks for the phone with key `$key`: replies to it, and knocks to the
     * author on the cases it names (its own). Never its own knocks. Oldest
     * first after `$after`, one page at a time.
     *
     * @param  list<string>  $caseIds
     * @return array{knocks: list<array{id: int, t: string, s: string}>, next: int, more: bool}
     */
    public function pull(string $key, array $caseIds, int $after): array
    {
        $rows = AppRelayKnock::query()
            ->where('id', '>', $after)
            ->where('sender_key', '!=', $key)
            ->where('expires_at', '>', now())
            ->where(function ($q) use ($key, $caseIds) {
                $q->where('recipient_key', $key);
                if ($caseIds !== []) {
                    $q->orWhere(fn ($q) => $q->whereNull('recipient_key')->whereIn('case_id', $caseIds));
                }
            })
            ->orderBy('id')
            ->limit(self::PAGE + 1)
            ->get(['id', 'tuple', 'signature']);

        $more = $rows->count() > self::PAGE;
        $rows = $rows->take(self::PAGE);

        return [
            'knocks' => $rows->map(fn (AppRelayKnock $row) => [
                'id' => $row->id,
                't' => AppCaseSignature::toBase64Url($row->tuple),
                's' => AppCaseSignature::toBase64Url($row->signature),
            ])->values()->all(),
            'next' => (int) ($rows->last()->id ?? $after),
            'more' => $more,
        ];
    }

    /**
     * The fields of a well-formed, signed, current knock; null otherwise.
     *
     * @return array{knock_key: string, case_id: string, recipient_key: string|null, sender_key: string, sent_at_ms: int}|null
     */
    public function parse(string $tuple, string $signature): ?array
    {
        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($tuple) > self::MAX_BOX + 256) {
            return null;
        }

        try {
            $t = MiniCbor::decode($tuple);
        } catch (InvalidArgumentException) {
            return null;
        }

        if (! is_array($t) || count($t) !== 7 || $t[0] !== 'k' || $t[1] !== 1) {
            return null;
        }

        [, , $case, $re, $time, $author, $box] = $t;

        if (! is_string($case) || ! preg_match(self::ULID, $case)
            || ($re !== null && (! is_string($re) || ! preg_match(self::KEY, $re)))
            || ! is_string($author) || ! preg_match(self::KEY, $author) || $author === $re
            || ! $box instanceof CborBytes || strlen($box->bytes) < self::BOX_OVERHEAD || strlen($box->bytes) > self::MAX_BOX) {
            return null;
        }

        // The app writes the time as a JavaScript number: an integer, sometimes encoded as a float.
        if (! (is_int($time) || (is_float($time) && floor($time) === $time && abs($time) < 2 ** 53))) {
            return null;
        }
        $time = (int) $time;
        $now = now()->getTimestampMs();
        if ($time < $now - self::TTL_DAYS * 86_400_000 || $time > $now + self::FUTURE_MS) {
            return null;
        }

        $publicKey = AppCaseSignature::fromBase64Url($author);
        if ($publicKey === null || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return null;
        }

        try {
            if (! sodium_crypto_sign_verify_detached($signature, $tuple, $publicKey)) {
                return null;
            }
        } catch (SodiumException) {
            return null;
        }

        return [
            'knock_key' => $author.'@'.$time,
            'case_id' => $case,
            'recipient_key' => $re,
            'sender_key' => $author,
            'sent_at_ms' => $time,
        ];
    }

    /**
     * The phones' own caps: so many live knocks per sender, so many per
     * sender, case and recipient. The site cannot tell whether a reply comes
     * from the case's author, so replies get a looser cap of their own.
     *
     * @param  array{case_id: string, recipient_key: string|null, sender_key: string}  $knock
     */
    private function withinCaps(array $knock): bool
    {
        $live = AppRelayKnock::query()
            ->where('sender_key', $knock['sender_key'])
            ->where('expires_at', '>', now());

        $sameKind = (clone $live)->when(
            $knock['recipient_key'] === null,
            fn ($q) => $q->whereNull('recipient_key'),
            fn ($q) => $q->whereNotNull('recipient_key'),
        )->count();

        $cap = $knock['recipient_key'] === null ? self::MAX_KNOCKS_PER_SENDER : self::MAX_REPLIES_PER_SENDER;
        if ($sameKind >= $cap) {
            return false;
        }

        $sameTarget = (clone $live)
            ->where('case_id', $knock['case_id'])
            ->when(
                $knock['recipient_key'] === null,
                fn ($q) => $q->whereNull('recipient_key'),
                fn ($q) => $q->where('recipient_key', $knock['recipient_key']),
            )->count();

        return $sameTarget < self::MAX_PER_TARGET;
    }
}
