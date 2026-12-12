<?php

namespace App\Services\Bans;

use App\Enums\BannedIdentifierType;
use App\Models\BannedIdentifier;
use App\Models\User;
use App\Notifications\BlockedSignupAttemptTelegram;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * The emails and social login ids that can no longer open or link an account.
 * Emails are normalized (case, Gmail dots, "+tag") and only their hash is
 * kept, with a masked copy for the admin list; social ids are kept as they
 * come.
 */
class BanList
{
    /**
     * Gmail answers to its other domain too.
     *
     * @var array<string, string>
     */
    private const array DOMAIN_ALIASES = ['googlemail.com' => 'gmail.com'];

    public static function normalizeEmail(string $email): string
    {
        $email = Str::lower(trim($email));

        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $domain = self::DOMAIN_ALIASES[$domain] ?? $domain;
        $local = Str::before($local, '+');

        if ($domain === 'gmail.com') {
            $local = str_replace('.', '', $local);
        }

        return $local.'@'.$domain;
    }

    public static function hash(BannedIdentifierType $type, string $value): string
    {
        $value = $type === BannedIdentifierType::Email ? self::normalizeEmail($value) : trim($value);

        return hash('sha256', $type->value.'|'.$value);
    }

    /**
     * What the admin list shows: "j***@gmail.com" for an email, the id itself
     * for a social login.
     */
    public static function mask(BannedIdentifierType $type, string $value): string
    {
        if ($type !== BannedIdentifierType::Email) {
            return trim($value);
        }

        $email = self::normalizeEmail($value);

        return Str::substr($email, 0, 1).'***@'.Str::after($email, '@');
    }

    public function blocks(BannedIdentifierType $type, ?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return false;
        }

        return BannedIdentifier::query()
            ->where('type', $type)
            ->where('value_hash', self::hash($type, $value))
            ->exists();
    }

    /**
     * Whether any of these identifiers is on the list.
     */
    public function blocksAny(?string $email = null, ?string $googleId = null, ?string $facebookId = null): bool
    {
        return $this->blocks(BannedIdentifierType::Email, $email)
            || $this->blocks(BannedIdentifierType::Google, $googleId)
            || $this->blocks(BannedIdentifierType::Facebook, $facebookId);
    }

    public function add(BannedIdentifierType $type, string $value, ?string $reason, ?User $addedBy = null, ?User $user = null): BannedIdentifier
    {
        return BannedIdentifier::query()->firstOrCreate(
            ['type' => $type, 'value_hash' => self::hash($type, $value)],
            [
                'display' => self::mask($type, $value),
                'reason' => $reason,
                'added_by' => $addedBy?->id,
                'user_id' => $user?->id,
            ],
        );
    }

    /**
     * Lists every identifier a banned account carries. Safe to run twice.
     *
     * @return list<BannedIdentifier>
     */
    public function banUser(User $user, ?string $reason, ?User $addedBy = null): array
    {
        $identifiers = array_filter([
            BannedIdentifierType::Email->value => $user->email,
            BannedIdentifierType::Google->value => $user->google_id,
            BannedIdentifierType::Facebook->value => $user->facebook_id,
        ], fn (?string $value): bool => $value !== null && trim($value) !== '');

        $entries = [];

        foreach ($identifiers as $type => $value) {
            $entries[] = $this->add(BannedIdentifierType::from($type), $value, $reason, $addedBy, $user);
        }

        return $entries;
    }

    /**
     * Lifting a ban lifts the entries it made. Entries an admin typed by hand
     * stay.
     */
    public function liftUser(User $user): int
    {
        return BannedIdentifier::query()->where('user_id', $user->id)->delete();
    }

    /**
     * Someone on the list tried to get in again: logged and told to the team.
     * The person only ever sees a generic error.
     */
    public function reportBlockedAttempt(string $channel, ?string $email = null, ?string $ip = null): void
    {
        $masked = $email !== null ? self::mask(BannedIdentifierType::Email, $email) : null;

        activity()
            ->withProperties(['type' => 'warning', 'channel' => $channel, 'email' => $masked, 'ip' => $ip])
            ->log('Intento bloqueado por la lista de bloqueo');

        $chatId = config('services.telegram-bot-api.business_chat_id')
            ?: config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)->notify(new BlockedSignupAttemptTelegram($channel, $masked, $ip));
        } catch (Throwable $e) {
            Log::error('Failed to announce a blocked signup attempt.', ['error' => $e->getMessage()]);
        }
    }
}
