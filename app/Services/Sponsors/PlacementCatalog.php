<?php

namespace App\Services\Sponsors;

/**
 * The placement codes the application is willing to serve. A contract can only
 * reference codes listed in config/sponsors.php.
 */
class PlacementCatalog
{
    public const ZONE_PAGE_INLINE = 'zone_page_inline';

    public const REPORT_DETAIL_FOOTER = 'report_detail_footer';

    public const ALERT_DIGEST_FOOTER = 'alert_digest_footer';

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public function all(): array
    {
        return (array) config('sponsors.placements', []);
    }

    /**
     * @return array<int, string>
     */
    public function codes(): array
    {
        return array_keys($this->all());
    }

    public function exists(string $code): bool
    {
        return array_key_exists($code, $this->all());
    }

    public function label(string $code): string
    {
        return $this->all()[$code]['label'] ?? $code;
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public function packages(): array
    {
        return (array) config('sponsors.packages', []);
    }

    public function packageExists(string $code): bool
    {
        return array_key_exists($code, $this->packages());
    }

    public function packageLabel(string $code): string
    {
        return $this->packages()[$code]['label'] ?? $code;
    }
}
