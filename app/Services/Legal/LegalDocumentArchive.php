<?php

namespace App\Services\Legal;

use App\Console\Commands\ArchiveLegalDocuments;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps the legal documents that were in force when somebody agreed to them.
 *
 * The contract says a purchased service is governed by the terms of its
 * purchase day, which is worth nothing if the only copy is the current one.
 * Both the live document and its snapshots live in the repository: they are
 * deployed with the code, reviewed in a merge request before they take effect,
 * and carried by the same history everything else is.
 *
 * Snapshots are taken by hand — {@see ArchiveLegalDocuments} —
 * because a version is published when a release ships it, not when a cron wakes up.
 */
abstract class LegalDocumentArchive
{
    /**
     * The live document, relative to the legal disk.
     */
    abstract public function documentPath(): string;

    /**
     * The directory holding this document's snapshots, relative to the legal disk.
     */
    abstract public function archivePath(): string;

    /**
     * How this document is named when we talk to a human about it.
     */
    abstract public function label(): string;

    public function live(): string
    {
        return (string) $this->disk()->get($this->documentPath());
    }

    /**
     * Snapshot the live document, unless an identical one is already the most
     * recent snapshot. Returns the version taken, or null when nothing changed.
     */
    public function snapshot(?Carbon $on = null): ?string
    {
        $live = $this->live();

        if (trim($live) === '') {
            return null;
        }

        $latest = $this->versions()->first();

        if ($latest !== null && $this->read($latest) === $live) {
            return null;
        }

        $version = ($on ?? now())->format('Y-m-d');

        $this->disk()->put($this->archivePath().'/'.$version.'.md', $live);

        return $version;
    }

    /**
     * Whether the live document has changed since the newest snapshot.
     *
     * A true here means a published change would go out with no record of the
     * version it replaces.
     */
    public function needsSnapshot(): bool
    {
        $live = $this->live();

        if (trim($live) === '') {
            return false;
        }

        $latest = $this->versions()->first();

        return $latest === null || $this->read($latest) !== $live;
    }

    /**
     * The version someone accepting the live document agrees to: the newest
     * snapshot when it matches, otherwise a short hash of the live text so the
     * acceptance can still be told apart.
     */
    public function currentVersion(): string
    {
        if (! $this->needsSnapshot() && ($latest = $this->versions()->first()) !== null) {
            return $latest;
        }

        return 'live-'.substr(sha1($this->live()), 0, 12);
    }

    /**
     * Archived versions, newest first.
     *
     * @return Collection<int, string>
     */
    public function versions(): Collection
    {
        /** @var Collection<int, string> $versions */
        $versions = collect($this->disk()->files($this->archivePath()))
            ->map(static fn (string $path): string => pathinfo($path, PATHINFO_FILENAME))
            ->filter(static fn (string $version): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $version))
            ->sortDesc()
            ->values();

        return $versions;
    }

    public function has(string $version): bool
    {
        return $this->versions()->contains($version);
    }

    public function read(string $version): ?string
    {
        if (! $this->has($version)) {
            return null;
        }

        return (string) $this->disk()->get($this->archivePath().'/'.$version.'.md');
    }

    protected function disk(): Filesystem
    {
        return Storage::disk('legal');
    }
}
