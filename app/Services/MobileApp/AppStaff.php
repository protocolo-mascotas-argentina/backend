<?php

namespace App\Services\MobileApp;

use App\Models\AppStaffKey;
use App\Models\AppStaffLinkCode;
use App\Models\User;
use App\Settings\MobileAppSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phones linked to accounts (mm-mobile docs/staff.md). Started as staff-only,
 * hence the names; now any account links. The account page shows an
 * 8-character code; the person types it into the phone, which makes a key
 * (the "staff key", app_staff_keys) that never leaves it and sends the code
 * signed with that key. From then on the phone signs with it, as it signs
 * everything else (AppCaseSignature): sightings it co-signs skip the review
 * window while the account qualifies (AppSightingTrust), and staff requests
 * are checked against the account's permissions at that moment. No token or
 * cookie lives on the phone.
 *
 * Staff means `manage posts`, the permission the sighting review asks for.
 */
class AppStaff
{
    public const string PERMISSION = 'manage posts';

    public const int MAX_KEYS = 5;

    public const int CODE_MINUTES = 10;

    public const int CODE_LENGTH = 8;

    /** No 0/O, 1/I/L: the code is read off one screen and typed into another. */
    public const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private AppCaseSignature $signature) {}

    public function enabled(): bool
    {
        return app(MobileAppSettings::class)->accountLink; // read now: the switch can flip while this lives
    }

    public function isStaff(?User $user): bool
    {
        return $user !== null && $user->can(self::PERMISSION);
    }

    /**
     * A fresh code for this account; earlier unused ones stop working.
     */
    public function issueCode(User $user): string
    {
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        DB::transaction(function () use ($user, $code) {
            AppStaffLinkCode::query()->where('user_id', $user->id)->whereNull('used_at')->delete();
            AppStaffLinkCode::query()->create([
                'user_id' => $user->id,
                'code_hash' => hash('sha256', $code),
                'expires_at' => now()->addMinutes(self::CODE_MINUTES),
            ]);
        });

        return $code;
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/', '', $code));
    }

    /**
     * Links the staff key the phone made to the account that showed the code.
     *
     * @throws ValidationException
     */
    public function link(string $code, string $staffKey, string $name): AppStaffKey
    {
        return DB::transaction(function () use ($code, $staffKey, $name) {
            $row = AppStaffLinkCode::query()
                ->where('code_hash', hash('sha256', self::normalizeCode($code)))
                ->lockForUpdate()
                ->first();

            if ($row === null || $row->used_at !== null || $row->expires_at->isPast()) {
                throw ValidationException::withMessages(['code' => 'El código no sirve: pedí uno nuevo en tu cuenta de misionmascota.org.']);
            }

            $user = $row->user;

            if (AppStaffKey::query()->where('staff_key', $staffKey)->exists()) {
                throw ValidationException::withMessages(['au' => 'Este teléfono ya estaba vinculado.']);
            }

            if (AppStaffKey::query()->active()->where('user_id', $user->id)->count() >= self::MAX_KEYS) {
                throw ValidationException::withMessages(['code' => 'Ya tenés '.self::MAX_KEYS.' teléfonos vinculados: desvinculá uno en tu cuenta.']);
            }

            $row->forceFill(['used_at' => now()])->save();

            $key = AppStaffKey::query()->create([
                'user_id' => $user->id,
                'staff_key' => $staffKey,
                'name' => $name,
            ]);

            activity()
                ->causedBy($user)
                ->performedOn($key)
                ->withProperties(['type' => 'info', 'name' => $name])
                ->log('vinculó la app de un teléfono a su cuenta');

            return $key;
        });
    }

    /**
     * The linked key behind a signed request, or null with why: a bad, stale
     * or replayed signature (422), a key that isn't linked (401), or, for
     * staff requests, an account that is no longer staff (403).
     *
     * @param  list<string>  $fields
     * @return array{key: AppStaffKey|null, status: int}
     */
    public function authenticate(string $action, string $staffKey, int $timeMs, string $sig, array $fields = [], bool $staffOnly = true): array
    {
        if (! $this->signature->verify($action, $staffKey, $timeMs, $sig, $fields)
            || ! Cache::add('app-staff-sig:'.hash('sha256', $sig), 1, AppCaseSignature::WINDOW_SECONDS * 2)) {
            return ['key' => null, 'status' => 422];
        }

        $key = AppStaffKey::query()->active()->with('user')->where('staff_key', $staffKey)->first();

        if ($key === null) {
            return ['key' => null, 'status' => 401];
        }

        if ($staffOnly && ! $this->isStaff($key->user)) {
            return ['key' => null, 'status' => 403];
        }

        $key->forceFill(['last_used_at' => now()])->save();

        return ['key' => $key, 'status' => 200];
    }

    /**
     * What the phone shows about its link.
     *
     * @return array{name: string, user: string, linked_at: string|null, staff: bool, skips_review: bool, why_not: string|null}
     */
    public function describe(AppStaffKey $key): array
    {
        $whyNot = app(AppSightingTrust::class)->whyNot($key->user);

        return [
            'name' => $key->name,
            'user' => (string) $key->user->name,
            'linked_at' => $key->created_at?->toIso8601String(),
            'staff' => $this->isStaff($key->user),
            'skips_review' => $whyNot === null,
            'why_not' => $whyNot,
        ];
    }

    /**
     * An active linked key, whatever the account may do.
     */
    public function activeKey(string $staffKey): ?AppStaffKey
    {
        return AppStaffKey::query()->active()->with('user')->where('staff_key', $staffKey)->first();
    }

    public function unlink(AppStaffKey $key, ?User $by = null): void
    {
        if ($key->revoked_at !== null) {
            return;
        }

        $key->forceFill(['revoked_at' => now()])->save();

        activity()
            ->causedBy($by ?? $key->user)
            ->performedOn($key)
            ->withProperties(['type' => 'info', 'name' => $key->name])
            ->log('desvinculó la app de un teléfono');
    }

    /**
     * @return Collection<int, AppStaffKey>
     */
    public function keysOf(User $user): Collection
    {
        return AppStaffKey::query()->active()->where('user_id', $user->id)->latest()->get();
    }
}
