<?php

namespace App\Services\MobileApp;

use App\Enums\AppTombstoneKind;
use App\Models\AppCarryReceipt;
use App\Models\AppCaseSubmission;
use App\Models\AppMeetingReceipt;
use App\Models\AppModerationTombstone;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Velitas\Velitas;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use SodiumException;

/**
 * Phone-to-phone spread (mm-mobile docs/spread.md, phase B). Phones send the
 * carry receipts they hold, `['c', 1, case, pet, giver, receiver, week]`
 * signed by both phones, and meeting receipts, `['m', 1, signer, subject,
 * week]` signed by the signer. Every record carries its own signatures, so
 * the request carries no key and any phone may hand over any record.
 *
 * A carry receipt counts once per post and receiver, ever, and only once the
 * receiver qualifies: someone other than the giver and the case's author
 * signed that they met it, or the site already vouches for it (a post
 * confirmed by e-mail). Until then it waits. A receiver that qualifies later
 * makes its waiting receipts count, if they are still recent.
 */
class CarryReceipts
{
    public const int MAX_WEEKS = 52;

    /** Weeks a receipt may be old and still light a velita when it starts to count. */
    public const int LIGHT_WEEKS = 2;

    private const string ULID = '/^[0-9A-HJKMNP-TV-Z]{26}$/';

    private const string MM_CASE = '/^mm:(\d{1,10})$/';

    private const string KEY = '/^[A-Za-z0-9_-]{43}$/';

    private const string WEEK = '/^(\d{4})-W(\d{2})$/';

    public function __construct(private Velitas $velitas) {}

    /**
     * Keeps the meeting receipts, then the carry receipts, then lights what
     * now counts. Returns the receiver signatures (base64url) of the carry
     * receipts the site holds now, new or already held, so the phone stops
     * sending them, and how many it refused.
     *
     * @param  list<array{t: string, s: string}>  $meetings
     * @param  list<array{t: string, g: string, r: string}>  $carries
     * @return array{done: list<string>, rejected: int, lit: int}
     */
    public function accept(array $meetings, array $carries): array
    {
        $subjects = [];
        foreach ($meetings as $m) {
            $subject = $this->keepMeeting((string) $m['t'], (string) $m['s']);
            if ($subject !== null) {
                $subjects[$subject] = true;
            }
        }

        $done = [];
        $rejected = 0;
        foreach ($carries as $c) {
            $receiver = $this->keepCarry((string) $c['t'], (string) $c['g'], (string) $c['r']);
            if ($receiver === null) {
                $rejected++;

                continue;
            }
            $done[] = (string) $c['r'];
            $subjects[$receiver] = true;
        }

        $lit = 0;
        foreach (array_keys($subjects) as $key) {
            $lit += $this->lightWaiting((string) $key);
        }

        return ['done' => $done, 'rejected' => $rejected, 'lit' => $lit];
    }

    /**
     * Network velitas waiting on a receiver that qualifies now.
     */
    public function lightWaiting(string $receiver): int
    {
        if (! $this->velitas->networkEnabled()) {
            return 0;
        }

        $oldest = self::weekOf(now()->subWeeks(self::LIGHT_WEEKS));
        $lit = 0;

        AppCarryReceipt::query()
            ->where('receiver_key', $receiver)
            ->whereNull('lit_at')
            ->whereNotNull('post_id')
            ->where('week', '>=', $oldest)
            ->get()
            ->each(function (AppCarryReceipt $carry) use (&$lit): void {
                $post = $carry->post;
                if (! ($post instanceof LostPet || $post instanceof FoundPet)) {
                    return;
                }
                if (! $this->qualifies($carry->receiver_key, $carry->giver_key, $this->authorOf($carry->case_id))) {
                    return;
                }
                if ($this->velitas->lightForNetwork($carry, $post)) {
                    $lit++;
                }
            });

        return $lit;
    }

    /**
     * Whether a receiver counts: met in person by a key that is neither the
     * giver nor the author, or vouched for by the site. A key removed by
     * moderation never counts.
     */
    public function qualifies(string $receiver, string $giver, ?string $author): bool
    {
        if ($this->removed($receiver)) {
            return false;
        }

        $vouched = AppCaseSubmission::query()->where('author_key', $receiver)->whereNotNull('verified_at')->exists();
        if ($vouched) {
            return true;
        }

        return AppMeetingReceipt::query()
            ->where('subject_key', $receiver)
            ->whereNotIn('signer_key', array_filter([$giver, $author]))
            ->where('week', '>=', self::weekOf(now()->subWeeks(self::MAX_WEEKS)))
            ->exists();
    }

    /**
     * The fields of a well-formed carry receipt with both signatures valid;
     * null otherwise.
     *
     * @return array{case_id: string, pet_id: int, giver_key: string, receiver_key: string, week: string}|null
     */
    public function parseCarry(string $tuple, string $giverSig, string $receiverSig): ?array
    {
        if (strlen($giverSig) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($receiverSig) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($tuple) > 256) {
            return null;
        }

        $t = $this->decode($tuple);
        if (! is_array($t) || count($t) !== 7 || $t[0] !== 'c' || $t[1] !== 1) {
            return null;
        }

        [, , $case, $pet, $giver, $receiver, $week] = $t;

        if (! is_string($case) || (! preg_match(self::ULID, $case) && ! preg_match(self::MM_CASE, $case))
            || ! is_int($pet) || $pet <= 0
            || ! is_string($giver) || ! preg_match(self::KEY, $giver)
            || ! is_string($receiver) || ! preg_match(self::KEY, $receiver) || $giver === $receiver
            || ! is_string($week) || ! $this->recentWeek($week)) {
            return null;
        }

        if (! $this->signed($tuple, $giverSig, $giver) || ! $this->signed($tuple, $receiverSig, $receiver)) {
            return null;
        }

        return ['case_id' => $case, 'pet_id' => $pet, 'giver_key' => $giver, 'receiver_key' => $receiver, 'week' => $week];
    }

    /**
     * The fields of a well-formed, signed meeting receipt; null otherwise.
     *
     * @return array{signer_key: string, subject_key: string, week: string}|null
     */
    public function parseMeeting(string $tuple, string $signature): ?array
    {
        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($tuple) > 160) {
            return null;
        }

        $t = $this->decode($tuple);
        if (! is_array($t) || count($t) !== 5 || $t[0] !== 'm' || $t[1] !== 1) {
            return null;
        }

        [, , $signer, $subject, $week] = $t;

        if (! is_string($signer) || ! preg_match(self::KEY, $signer)
            || ! is_string($subject) || ! preg_match(self::KEY, $subject) || $signer === $subject
            || ! is_string($week) || ! $this->recentWeek($week)) {
            return null;
        }

        return $this->signed($tuple, $signature, $signer) ? ['signer_key' => $signer, 'subject_key' => $subject, 'week' => $week] : null;
    }

    /**
     * ISO 8601 week of a time, "2026-W50", as the phones write it.
     */
    public static function weekOf(Carbon $time): string
    {
        return sprintf('%04d-W%02d', $time->isoWeekYear, $time->isoWeek);
    }

    /**
     * The receiver's key when the receipt is held now (new or already there);
     * null when it is refused.
     */
    private function keepCarry(string $tupleB64, string $giverB64, string $receiverB64): ?string
    {
        $tuple = AppCaseSignature::fromBase64Url($tupleB64);
        $giverSig = AppCaseSignature::fromBase64Url($giverB64);
        $receiverSig = AppCaseSignature::fromBase64Url($receiverB64);
        $carry = $tuple === null || $giverSig === null || $receiverSig === null ? null : $this->parseCarry($tuple, $giverSig, $receiverSig);

        if ($carry === null || $this->removed($carry['giver_key']) || $this->removed($carry['receiver_key'])) {
            return null;
        }

        $post = $this->postOf($carry['case_id'], $carry['pet_id']);
        if ($post === false) {
            return null; // the case is not the post the receipt names
        }

        $author = $this->authorOf($carry['case_id']);
        if ($author === $carry['receiver_key'] || ($author !== null && $this->removed($author))) {
            return null;
        }

        if (AppCarryReceipt::query()->where('pet_id', $carry['pet_id'])->where('receiver_key', $carry['receiver_key'])->exists()) {
            return $carry['receiver_key'];
        }

        try {
            AppCarryReceipt::query()->create([
                ...$carry,
                'post_type' => $post?->getMorphClass(),
                'post_id' => $post?->getKey(),
                'tuple' => $tuple,
                'giver_signature' => $giverSig,
                'receiver_signature' => $receiverSig,
            ]);
        } catch (QueryException) {
            // the same receipt sent twice at once
        }

        return $carry['receiver_key'];
    }

    /**
     * The subject's key when the receipt was kept; null otherwise. One per
     * signer and subject: a newer week replaces the older one.
     */
    private function keepMeeting(string $tupleB64, string $signatureB64): ?string
    {
        $tuple = AppCaseSignature::fromBase64Url($tupleB64);
        $signature = AppCaseSignature::fromBase64Url($signatureB64);
        $m = $tuple === null || $signature === null ? null : $this->parseMeeting($tuple, $signature);

        if ($m === null) {
            return null;
        }

        $held = AppMeetingReceipt::query()->where('signer_key', $m['signer_key'])->where('subject_key', $m['subject_key'])->first();
        if ($held !== null && $held->week >= $m['week']) {
            return null;
        }

        try {
            AppMeetingReceipt::query()->updateOrCreate(
                ['signer_key' => $m['signer_key'], 'subject_key' => $m['subject_key']],
                ['week' => $m['week'], 'tuple' => $tuple, 'signature' => $signature],
            );
        } catch (QueryException) {
            return null;
        }

        return $m['subject_key'];
    }

    /**
     * The lost or found post of the pet the receipt names, null when it has
     * none (kept, it may never light), or false when the case id is not that
     * post: an imported case must name its own pet, a phone case the post it
     * was published as.
     */
    private function postOf(string $caseId, int $petId): LostPet|FoundPet|null|false
    {
        if (preg_match(self::MM_CASE, $caseId, $m)) {
            if ((int) $m[1] !== $petId) {
                return false;
            }
        } else {
            $submission = AppCaseSubmission::query()->where('case_id', $caseId)->first();
            if ($submission === null || $submission->post()?->petable_id !== $petId) {
                return false;
            }
        }

        $pet = Pet::query()->find($petId);
        if ($pet === null) {
            return null;
        }

        return $pet->lostPet ?? $pet->foundPet;
    }

    /**
     * The phone key that wrote a case, or null for a post imported from the site.
     */
    private function authorOf(string $caseId): ?string
    {
        if (! preg_match(self::ULID, $caseId)) {
            return null;
        }

        return AppCaseSubmission::query()->where('case_id', $caseId)->value('author_key');
    }

    private function removed(string $key): bool
    {
        return AppModerationTombstone::query()->where('kind', AppTombstoneKind::Author)->where('target', $key)->exists();
    }

    private function recentWeek(string $week): bool
    {
        if (! preg_match(self::WEEK, $week, $m) || (int) $m[2] < 1 || (int) $m[2] > 53) {
            return false;
        }

        $next = self::weekOf(now()->addWeek());
        $oldest = self::weekOf(now()->subWeeks(self::MAX_WEEKS));

        return $week >= $oldest && $week <= $next;
    }

    private function decode(string $tuple): mixed
    {
        try {
            return MiniCbor::decode($tuple);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function signed(string $message, string $signature, string $key): bool
    {
        $publicKey = AppCaseSignature::fromBase64Url($key);
        if ($publicKey === null || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached($signature, $message, $publicKey);
        } catch (SodiumException) {
            return false;
        }
    }
}
