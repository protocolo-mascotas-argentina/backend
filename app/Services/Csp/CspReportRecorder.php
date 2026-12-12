<?php

namespace App\Services\Csp;

use App\Models\CspViolation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns the CSP reports browsers POST into grouped CspViolation rows. Both formats
 * arrive at the same endpoint: the legacy `report-uri` body ({"csp-report": {...}},
 * kebab-case keys) and the Reporting API batch ([{"type": "csp-violation", "body":
 * {...}}], camelCase keys).
 *
 * Reports are untrusted input from any visitor, so everything is normalized before
 * it is stored: query strings and fragments are dropped (they can carry tokens or
 * personal data), numeric path segments collapse to {n} so every pet page groups
 * together, values are truncated, and noise from browser extensions is ignored.
 */
class CspReportRecorder
{
    public const MAX_REPORTS_PER_REQUEST = 20;

    private const EXTENSION_SCHEMES = ['chrome-extension', 'moz-extension', 'safari-extension', 'safari-web-extension', 'webkit-masked-url'];

    /**
     * @return int how many violations were recorded
     */
    public function record(string $body): int
    {
        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            return 0;
        }

        $recorded = 0;

        foreach (array_slice($this->reports($decoded), 0, self::MAX_REPORTS_PER_REQUEST) as $report) {
            $violation = $this->normalize($report);

            if ($violation === null) {
                continue;
            }

            $this->store($violation);
            $recorded++;
        }

        return $recorded;
    }

    /**
     * @param  array<mixed>  $decoded
     * @return list<array<string, mixed>>
     */
    private function reports(array $decoded): array
    {
        if (isset($decoded['csp-report']) && is_array($decoded['csp-report'])) {
            return [$decoded['csp-report']];
        }

        if (! array_is_list($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn (mixed $item): bool => is_array($item)
                && ($item['type'] ?? null) === 'csp-violation'
                && is_array($item['body'] ?? null))
            ->map(fn (array $item): array => $item['body'])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array{directive: string, blocked_uri: string, document_path: string, source_file: ?string, line_number: ?int, sample: ?string, disposition: string}|null
     */
    private function normalize(array $report): ?array
    {
        $directive = $this->text($report['effectiveDirective'] ?? $report['effective-directive'] ?? $report['violated-directive'] ?? null);
        $directive = $directive === null ? null : Str::before($directive, ' ');

        if ($directive === null || ! preg_match('/^[a-z-]{1,64}$/', $directive)) {
            return null;
        }

        $blockedUri = $this->text($report['blockedURL'] ?? $report['blocked-uri'] ?? null) ?? 'inline';
        $sourceFile = $this->text($report['sourceFile'] ?? $report['source-file'] ?? null);

        if ($this->fromExtension($blockedUri) || $this->fromExtension($sourceFile)) {
            return null;
        }

        $line = $report['lineNumber'] ?? $report['line-number'] ?? null;
        $disposition = $this->text($report['disposition'] ?? null);

        return [
            'directive' => $directive,
            'blocked_uri' => $this->resource($blockedUri),
            'document_path' => $this->documentPath($this->text($report['documentURL'] ?? $report['document-uri'] ?? null)),
            'source_file' => $sourceFile === null ? null : $this->resource($sourceFile),
            'line_number' => is_numeric($line) && $line > 0 ? (int) $line : null,
            'sample' => $this->text($report['sample'] ?? $report['script-sample'] ?? null, 255),
            'disposition' => $disposition === 'enforce' ? 'enforce' : 'report',
        ];
    }

    /**
     * @param  array{directive: string, blocked_uri: string, document_path: string, source_file: ?string, line_number: ?int, sample: ?string, disposition: string}  $violation
     */
    private function store(array $violation): void
    {
        $now = now();
        $fingerprint = sha1(implode('|', [
            $violation['directive'],
            $violation['blocked_uri'],
            $violation['document_path'],
            $violation['source_file'] ?? '',
            $violation['line_number'] ?? '',
        ]));

        CspViolation::query()->upsert(
            [$violation + ['fingerprint' => $fingerprint, 'hits' => 1, 'first_seen_at' => $now, 'last_seen_at' => $now]],
            ['fingerprint'],
            ['hits' => DB::raw('hits + 1'), 'last_seen_at' => $now, 'sample' => $violation['sample']],
        );
    }

    /**
     * Keywords like `inline` or `eval` pass through; URLs keep scheme, host and path.
     */
    private function resource(string $value): string
    {
        if (! str_contains($value, ':')) {
            return Str::limit($value, 255, '');
        }

        $parts = parse_url($value);

        if ($parts === false || ! isset($parts['scheme'])) {
            return Str::limit(Str::before(Str::before($value, '?'), '#'), 255, '');
        }

        if (! isset($parts['host'])) {
            return Str::limit($parts['scheme'], 255, '');
        }

        return Str::limit($parts['scheme'].'://'.$parts['host'].($parts['path'] ?? ''), 255, '');
    }

    private function documentPath(?string $url): string
    {
        $path = $url === null ? null : parse_url($url, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return '/';
        }

        return Str::limit(preg_replace('#/\d+(?=/|$)#', '/{n}', $path), 255, '');
    }

    private function fromExtension(?string $value): bool
    {
        return $value !== null && in_array(Str::before($value, ':'), self::EXTENSION_SCHEMES, true);
    }

    private function text(mixed $value, int $limit = 2048): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Str::limit(trim($value), $limit, '');
    }
}
