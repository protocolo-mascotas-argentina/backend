<?php

namespace App\Traits;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

/**
 * A published document kept as one frozen JSON file per released version, so
 * a code change can't silently rewrite what was already published.
 */
trait ReadsFrozenVersions
{
    /**
     * The folder holding one {semver}.json file per released version.
     */
    abstract protected function directory(): string;

    /**
     * Released versions, newest first.
     *
     * @return Collection<int, string>
     */
    public function versions(): Collection
    {
        return collect(File::glob($this->directory().'/*.json'))
            ->map(fn (string $path): string => basename($path, '.json'))
            ->sort(fn (string $a, string $b): int => version_compare($b, $a))
            ->values();
    }

    public function latest(): ?string
    {
        return $this->versions()->first();
    }

    public function has(string $version): bool
    {
        return $this->versions()->contains($version);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function read(string $version): ?array
    {
        if (! $this->has($version)) {
            return null;
        }

        return json_decode(File::get($this->directory().'/'.$version.'.json'), true, flags: JSON_THROW_ON_ERROR);
    }
}
