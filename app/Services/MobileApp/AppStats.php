<?php

namespace App\Services\MobileApp;

use App\Http\Requests\MobileApp\StoreAppStatsRequest;
use App\Models\AppCaseSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Settings\MobileAppSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Stores the phone app's daily usage reports (mm-mobile docs/stats.md).
 * Reports are unsigned, so every number is an estimate: one row per stats ID
 * and day (first one wins), case hashes checked one by one, and a stats ID
 * that is one of too many new ones from the same address that day is kept
 * but marked `suspect`, which the dashboard leaves out.
 */
class AppStats
{
    public const int MAX_AGE_DAYS = 31;

    /** New stats IDs from one address in a day before the rest are suspect. */
    public const int NEW_PER_IP = 100; // mobile carriers put many phones behind one address

    private const array SOURCES = ['me', 'mm', 'peer'];

    private const array KINDS = ['L', 'F', 'S'];

    private const array HOWS = ['qr', 'rtc', 'file', 'link', 'import', 'me'];

    private const string HASH = '/^[A-Za-z0-9_-]{11}$/';

    /** Below this many phones a case's reach is answered null (mm-mobile docs/stats.md, "Reach shown to the family"). */
    public const int REACH_SHOWN_FROM = 3;

    public const int MAX_REACH = 50;

    public function __construct(private MobileAppSettings $settings) {}

    /** Whether the app may hash with this salt name now: this year's, or last year's during January. */
    public function saltAccepted(string $id): bool
    {
        return $id === $this->settings->statsSaltId
            || ($id !== '' && $id === $this->settings->statsPreviousSaltId && now()->month === 1);
    }

    /**
     * Stores what is new and answers every day the site holds or refuses for
     * good, so the phone drops them from its queue.
     *
     * @param  list<array<string, mixed>>  $reports
     * @return array{done: list<string>, stored: int}
     */
    public function accept(string $statsId, string $saltId, array $reports, string $ip): array
    {
        $today = now()->startOfDay();
        $done = [];
        $stored = 0;
        $known = DB::table('app_stat_reports')->where('stats_id', $statsId)->exists();
        $suspect = ! $known && $this->tooManyNew($ip);

        foreach ($reports as $r) {
            $d = (string) $r['d'];
            $done[] = $d;
            $day = Carbon::parse($d)->startOfDay();
            if ($day->gt($today->copy()->addDay()) || $day->lt($today->copy()->subDays(self::MAX_AGE_DAYS))) {
                continue; // refused for good
            }

            $week = $day->format('o-\WW');
            $g = is_array($r['g'] ?? null) ? $r['g'] : [];
            $place = ['province' => $this->str($g['p'] ?? null, 60), 'cell' => $this->str($g['c'] ?? null, 4)];

            $row = $this->row($statsId, $day->toDateString(), $week, $r, $place, $g['s'] ?? null, ! $known && $stored === 0, $suspect);
            if (! DB::table('app_stat_reports')->insertOrIgnore($row)) {
                continue; // already held
            }
            $stored++;

            $base = ['salt_id' => $saltId, 'stats_id' => $statsId, 'suspect' => $suspect] + $place;
            $this->insertChunked('app_stat_arrivals', $this->arrivals($r['a'] ?? [], $base, $day->toDateString(), $week));
            if (isset($r['w'])) {
                $this->insertChunked('app_stat_holdings', $this->holdings($r['w'], $base, $week));
            }
        }

        return ['done' => array_values(array_unique($done)), 'stored' => $stored];
    }

    /**
     * How many phones hold each case, for the family only: never a payoff,
     * since reports are unsigned. `now` is the last complete ISO week's
     * holdings (the current week's still arrive day by day), `prev` the week
     * before, `ever` the phones the case arrived on this salt year. Suspect
     * IDs are left out; small or unknown counts come back null alike.
     *
     * @param  list<string>  $hashes
     * @return array{week: string, reach: array<string, array{now: int, prev: ?int, ever: int}|null>}
     */
    public function reach(string $saltId, array $hashes): array
    {
        $week = now()->subWeek()->format('o-\WW');
        $reach = [];
        foreach (array_unique($hashes) as $h) {
            $reach[$h] = $this->reachOf($saltId, [$h]);
        }

        return ['week' => $week, 'reach' => $reach];
    }

    /**
     * The reach of a site post, counting each phone once across the case ids
     * the app may know it by: the import `mm:<pet>` and the phone case it was
     * published from. Null while stats are off or the count is small.
     *
     * @return array{now: int, prev: ?int, ever: int}|null
     */
    public function reachOfPost(LostPet|FoundPet $post): ?array
    {
        if (! $this->settings->acceptStats || $this->settings->statsSalt === '' || ! $post->petable_id) {
            return null;
        }

        $ids = ['mm:'.$post->petable_id];
        $submissions = AppCaseSubmission::query()
            ->whereHas('formSubmission', fn ($q) => $q->where('reportable_type', $post->getMorphClass())->where('reportable_id', $post->getKey()))
            ->pluck('case_id');
        foreach ($submissions as $caseId) {
            $ids[] = (string) $caseId;
        }

        return $this->reachOf($this->settings->statsSaltId, array_map(fn (string $id): string => self::hashId($this->settings->statsSalt, $id), $ids));
    }

    /**
     * @param  list<string>  $hashes  one case under all the ids it travels as
     * @return array{now: int, prev: ?int, ever: int}|null
     */
    private function reachOf(string $saltId, array $hashes): ?array
    {
        $phones = fn (string $week): int => DB::table('app_stat_holdings')
            ->where('week', $week)->where('salt_id', $saltId)->whereIn('case_hash', $hashes)->where('suspect', false)
            ->distinct()->count('stats_id');

        $now = $phones(now()->subWeek()->format('o-\WW'));
        if ($now < self::REACH_SHOWN_FROM) {
            return null;
        }
        $prev = $phones(now()->subWeeks(2)->format('o-\WW'));
        $ever = DB::table('app_stat_arrivals')
            ->where('salt_id', $saltId)->whereIn('case_hash', $hashes)->where('suspect', false)
            ->distinct()->count('stats_id');

        return ['now' => $now, 'prev' => $prev > 0 ? $prev : null, 'ever' => max($ever, $now)];
    }

    /** @param  array<string, mixed>  $r
     * @param  array{province: ?string, cell: ?string}  $place
     * @return array<string, mixed>
     */
    private function row(string $statsId, string $day, string $week, array $r, array $place, mixed $source, bool $first, bool $suspect): array
    {
        $n = $r['n'];
        $c = $r['c'];
        $e = $r['e'];
        $held = $this->kindTable($c['held'] ?? []);
        $created = $this->kindCounts($c['created'] ?? []);

        return [
            'stats_id' => $statsId,
            'day' => $day,
            'week' => $week,
            'version' => (string) $r['v'],
            'os' => (string) $r['u']['os'],
            'pwa' => (bool) $r['u']['pwa'],
            'notif' => (string) $r['u']['notif'],
            'province' => $place['province'],
            'cell' => $place['cell'],
            'geo_source' => in_array($source, ['zone', 'own', 'derived'], true) ? $source : null,
            'syncs_qr' => (int) $n['sync']['qr'],
            'syncs_rtc' => (int) $n['sync']['rtc'],
            'syncs_file' => (int) $n['sync']['file'],
            'syncs_link' => (int) $n['sync']['link'],
            'peers' => (int) $n['peers'],
            'contacts' => (int) $n['contacts'],
            'att' => (bool) $n['att'],
            'met' => (bool) $n['met'],
            'pub' => (bool) $n['pub'],
            'held' => array_sum(array_map('array_sum', $held)),
            'held_by' => json_encode((object) $held),
            'created' => array_sum($created),
            'received' => (int) $c['received'],
            'sent' => (int) $c['sent'],
            'reunited' => (int) $c['reunited'],
            'closed' => (int) $c['closed'],
            'imported' => (int) $c['imported'],
            'votes' => (int) $e['votes'],
            'knocks_out' => (int) $e['knocksOut'],
            'knocks_in' => (int) $e['knocksIn'],
            'followed' => (int) $e['followed'],
            'volunteer' => (bool) $e['volunteer'],
            'family' => (int) $e['family'],
            'keeper' => (int) $e['keeper'],
            'matches' => (int) $e['matches'],
            'first' => $first,
            'suspect' => $suspect,
            'created_at' => now(),
        ];
    }

    /** @return array<string, int> */
    private function kindCounts(mixed $x): array
    {
        $out = [];
        foreach (self::KINDS as $k) {
            $v = is_array($x) ? ($x[$k] ?? 0) : 0;
            if (is_int($v) && $v > 0 && $v <= 1_000_000) {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    /** @return array<string, array<string, int>> */
    private function kindTable(mixed $x): array
    {
        $out = [];
        foreach (self::SOURCES as $s) {
            $row = $this->kindCounts(is_array($x) ? ($x[$s] ?? []) : []);
            if ($row) {
                $out[$s] = $row;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $base
     * @return list<array<string, mixed>>
     */
    private function arrivals(mixed $list, array $base, string $day, string $week): array
    {
        $out = [];
        foreach (is_array($list) ? array_slice($list, 0, StoreAppStatsRequest::MAX_CASES) : [] as $x) {
            if (! is_array($x) || count($x) !== 4 || ! $this->entry($x) || ! in_array($x[3], self::HOWS, true)) {
                continue;
            }
            $out[$x[0]] = $base + ['case_hash' => $x[0], 'src' => $x[1], 'kind' => $x[2], 'how' => $x[3], 'day' => $day, 'week' => $week];
        }

        return array_values($out);
    }

    /**
     * @param  array<string, mixed>  $base
     * @return list<array<string, mixed>>
     */
    private function holdings(mixed $list, array $base, string $week): array
    {
        $out = [];
        foreach (is_array($list) ? array_slice($list, 0, StoreAppStatsRequest::MAX_CASES) : [] as $x) {
            if (! is_array($x) || count($x) !== 3 || ! $this->entry($x)) {
                continue;
            }
            $out[$x[0]] = $base + ['case_hash' => $x[0], 'src' => $x[1], 'kind' => $x[2], 'week' => $week];
        }

        return array_values($out);
    }

    /** @param  array<int, mixed>  $x */
    private function entry(array $x): bool
    {
        return is_string($x[0] ?? null) && preg_match(self::HASH, $x[0])
            && in_array($x[1] ?? null, self::SOURCES, true)
            && in_array($x[2] ?? null, self::KINDS, true);
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function insertChunked(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insertOrIgnore($chunk);
        }
    }

    private function str(mixed $x, int $max): ?string
    {
        return is_string($x) && $x !== '' ? mb_substr($x, 0, $max) : null;
    }

    /** Counts a new stats ID from this address today; true past the limit. The address itself is not kept. */
    private function tooManyNew(string $ip): bool
    {
        $key = 'app-stats-new:'.hash('sha256', $ip).':'.now()->toDateString();
        Cache::add($key, 0, now()->addDay());

        return Cache::increment($key) > self::NEW_PER_IP;
    }

    /** The hash a phone sends for a case ID under a salt: first 8 bytes of SHA-256(salt ‖ id), base64url. */
    public static function hashId(string $saltB64url, string $caseId): string
    {
        $salt = base64_decode(strtr($saltB64url, '-_', '+/'));

        return rtrim(strtr(base64_encode(substr(hash('sha256', $salt.$caseId, true), 0, 8)), '+/', '-_'), '=');
    }
}
