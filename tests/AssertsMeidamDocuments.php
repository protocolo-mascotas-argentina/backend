<?php

namespace Tests;

use App\Services\Standards\MeidamStandard;
use Illuminate\Support\Collection;

/**
 * Checks MEIDAM-AR documents and their parts against a frozen version of the
 * standard: only documented fields, required ones present, values from the
 * closed lists, palettes and patterns.
 */
trait AssertsMeidamDocuments
{
    /**
     * A whole document: its version, the entities it carries and at most one of
     * each exclusive group.
     *
     * @param  array<string, mixed>  $document
     */
    protected function assertMeidamDocument(array $document): void
    {
        $version = $document['meidam_version'];
        $entities = collect($this->meidamStandard($version)['entities'])->reject(fn (array $entity): bool => $entity['embedded'] ?? false)->keyBy('key');
        $carried = $entities->only(array_keys($document));

        $this->assertEqualsCanonicalizing(array_values(array_diff(array_keys($document), ['$schema', 'meidam_version'])), $carried->keys()->all(), 'The document carries keys that are not MEIDAM-AR entities.');

        foreach ($carried->whereNotNull('exclusive')->groupBy('exclusive') as $group => $members) {
            $this->assertCount(1, $members, "The document carries more than one {$group}.");
        }

        foreach ($carried->keys() as $key) {
            $this->assertDocumented($version, $key, $document[$key]);
        }
    }

    /**
     * @param  array<string, mixed>  $example
     */
    protected function assertDocumented(string $version, string $entity, array $example): void
    {
        $fields = $this->meidamFields($entity, $version);
        $palettes = $this->meidamStandard($version)['palettes'];

        foreach ($fields->where('required', true)->keys() as $name) {
            $this->assertArrayHasKey($name, $example, "{$version} {$entity} example misses required {$name}.");
        }

        foreach ($example as $name => $value) {
            $this->assertArrayHasKey($name, $fields->all(), "{$version} {$entity} example uses undocumented {$name}.");

            $field = $fields[$name];

            if (isset($field['values'])) {
                $this->assertContains($value, array_column($field['values'], 'code'), "{$version} {$entity}.{$name} is not a documented value.");
            }

            if (isset($field['palette'])) {
                $this->assertContains($value, array_column($palettes[$field['palette']], 'code'));
            }

            if (isset($field['pattern'])) {
                $this->assertMatchesRegularExpression('/'.$field['pattern'].'/', $value, "{$version} {$entity}.{$name} doesn't match its pattern.");
            }

            if (isset($field['ref'])) {
                $this->assertDocumented($version, $field['ref'], $value);
            }

            if (isset($field['items'])) {
                $this->assertLessThanOrEqual($field['maxItems'] ?? PHP_INT_MAX, count($value));

                foreach ($value as $item) {
                    $this->assertDocumented($version, $field['items'], $item);
                }
            }

            if (in_array($name, ['lat', 'lng'], true) && version_compare($version, '0.3.0', '>=')) {
                $this->assertSame(round($value, 3), $value, "{$version} {$entity}.{$name} has more than three decimals.");
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function meidamStandard(?string $version = null): array
    {
        $standard = app(MeidamStandard::class);

        return $standard->read($version ?? $standard->latest());
    }

    /**
     * @return Collection<string, array<string, mixed>>
     */
    protected function meidamFields(string $entity, ?string $version = null): Collection
    {
        return collect(collect($this->meidamStandard($version)['entities'])->firstWhere('key', $entity)['groups'])
            ->flatMap(fn (array $group): array => $group['fields'])
            ->keyBy('name');
    }
}
