<?php

namespace App\Services\MobileApp;

use App\Enums\AppReportReason;
use App\Enums\AppTombstoneKind;
use App\Http\Requests\MobileApp\StoreAppReportRequest;
use App\Models\AppModerationReport;
use App\Models\AppModerationTombstone;
use App\Models\User;
use App\Settings\MobileAppSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Moderation for the phone app (mm-mobile, docs/trust.md phase 3). Phones
 * report cases they received; staff look at them here and may remove a case,
 * a photo (every copy, whoever signs it) or everything a key signed. A removal
 * is a tombstone signed by {@see AppModerationKey}: phones fetch them and pass
 * them to each other, and refuse what they name. Never lifted.
 *
 * A report holds the case as its reporter saw it and its small photos, kept
 * on the private disk and purged 30 days after review.
 */
class AppModeration
{
    public const int DAILY_PER_KEY = 10;

    public const int DAILY_PER_IP = 30;

    public const int TOMBSTONE_DAYS = 365;

    public const int PURGE_AFTER_DAYS = 30;

    public const int PAGE = 500;

    public const string DISK = 'media-private';

    public function __construct(private MobileAppSettings $settings, private AppModerationKey $key) {}

    /**
     * @return array{report: AppModerationReport, created: bool}
     *
     * @throws ValidationException
     */
    public function submit(StoreAppReportRequest $request): array
    {
        $case = $request->caseData();
        $reporter = (string) $request->validated('au');

        $existing = AppModerationReport::query()->where('reporter_key', $reporter)->where('case_id', (string) $case['id'])->first();
        if ($existing !== null) {
            return ['report' => $existing, 'created' => false];
        }

        if (! $this->settings->acceptReports) {
            throw ValidationException::withMessages(['case' => 'Por ahora no estamos recibiendo denuncias desde la app.']);
        }

        foreach (['ip:'.$request->ip() => self::DAILY_PER_IP, 'key:'.$reporter => self::DAILY_PER_KEY] as $k => $max) {
            if (RateLimiter::tooManyAttempts('app-report:'.$k, $max)) {
                throw ValidationException::withMessages(['case' => 'Mandaste muchas denuncias hoy. Probá de nuevo mañana.']);
            }
        }

        $folder = 'app-reports/'.Str::uuid()->toString();
        $photos = [];
        foreach ($request->photos() as $i => $photo) {
            $bytes = (string) file_get_contents($photo->getRealPath());
            $path = $folder.'/'.($i + 1).'.'.($photo->guessExtension() ?: 'jpg');
            Storage::disk(self::DISK)->put($path, $bytes);
            // The same digest phones keep for a photo: the first 16 bytes of its SHA-256, hex.
            $photos[] = ['path' => $path, 'digest' => substr(hash('sha256', $bytes), 0, 32)];
        }

        $report = AppModerationReport::query()->create([
            'reporter_key' => $reporter,
            'case_id' => (string) $case['id'],
            'case_version' => (int) $case['v'],
            'author_key' => (string) $case['au'],
            'reason' => $request->validated('reason'),
            'note' => $request->validated('note'),
            'document' => $case,
            'photos' => $photos,
            'ip_address' => $request->ip(),
        ]);

        RateLimiter::hit('app-report:ip:'.$request->ip(), 86400);
        RateLimiter::hit('app-report:key:'.$reporter, 86400);

        return ['report' => $report, 'created' => true];
    }

    /**
     * Removes something from every phone and closes the reports it answers.
     * The same target removed twice keeps the first tombstone.
     */
    public function remove(AppModerationReport $report, AppTombstoneKind $kind, string $target, User $by): AppModerationTombstone
    {
        if (! $this->key->usable()) {
            throw new RuntimeException('La clave de moderación no está configurada o su certificado venció.');
        }

        return DB::transaction(function () use ($report, $kind, $target, $by) {
            $tombstone = AppModerationTombstone::query()->where('kind', $kind->value)->where('target', $target)->first()
                ?? $this->issue($kind, $target, $report->author_key, $report->reason, $report, $by);

            $answered = match ($kind) {
                AppTombstoneKind::Author => AppModerationReport::query()->where('author_key', $report->author_key),
                default => AppModerationReport::query()->where('case_id', $report->case_id),
            };
            $answered->whereNull('resolved_at')->update(['resolved_at' => now(), 'resolved_by' => $by->id, 'resolution' => 'removed-'.$kind->value]);

            return $tombstone;
        });
    }

    public function dismiss(AppModerationReport $report, User $by): void
    {
        $report->update(['resolved_at' => now(), 'resolved_by' => $by->id, 'resolution' => 'dismissed']);
    }

    /**
     * Tombstones still in force after a cursor (the last id the phone saw), oldest first.
     *
     * @return array{tombstones: list<array<string, mixed>>, next: int}
     */
    public function since(int $cursor): array
    {
        /** @var Collection<int, AppModerationTombstone> $rows */
        $rows = AppModerationTombstone::query()
            ->where('id', '>', $cursor)
            ->where('until_ms', '>', now()->getTimestampMs())
            ->orderBy('id')
            ->limit(self::PAGE)
            ->get();

        return ['tombstones' => $rows->map->toWire()->values()->all(), 'next' => (int) ($rows->last()->id ?? $cursor)];
    }

    /**
     * Empties document and photos of reports reviewed more than 30 days ago. The row stays.
     */
    public function purge(): int
    {
        $n = 0;
        AppModerationReport::query()
            ->whereNull('purged_at')
            ->where('resolved_at', '<', now()->subDays(self::PURGE_AFTER_DAYS))
            ->each(function (AppModerationReport $report) use (&$n) {
                foreach ($report->photos ?? [] as $photo) {
                    Storage::disk(self::DISK)->delete($photo['path']);
                }
                $report->update(['document' => null, 'photos' => null, 'purged_at' => now()]);
                $n++;
            });

        return $n;
    }

    private function issue(AppTombstoneKind $kind, string $target, ?string $authorKey, AppReportReason $reason, AppModerationReport $report, User $by): AppModerationTombstone
    {
        $issued = now()->getTimestampMs();
        $until = now()->addDays(self::TOMBSTONE_DAYS)->getTimestampMs();
        $op = $this->key->publicKey();
        $cert = (array) $this->key->cert();

        return AppModerationTombstone::query()->create([
            'kind' => $kind->value,
            'target' => $target,
            'author_key' => $authorKey,
            'reason' => $reason->value,
            'issued_ms' => $issued,
            'until_ms' => $until,
            'op_key' => $op,
            'signature' => $this->key->sign(AppModerationKey::tombstoneMessage($kind->value, $target, $authorKey, $reason->value, $issued, $until, $op)),
            'cert_from_ms' => $cert['from'],
            'cert_until_ms' => $cert['until'],
            'cert_signature' => $cert['sig'],
            'report_id' => $report->id,
            'issued_by' => $by->id,
        ]);
    }
}
