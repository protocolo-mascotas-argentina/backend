<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OrphanedUploadsController extends Controller
{
    private const UPLOADS_ROOT = 'uploads';

    public function index(Request $request): View
    {
        $minAgeHours = (int) $request->input('min_age_hours', 24);
        $search = trim((string) $request->input('search', ''));

        $orphans = $this->collectOrphans($minAgeHours, $search);

        $bytes = array_sum(array_column($orphans, 'size_bytes'));

        $totals = [
            'count' => count($orphans),
            'files' => array_sum(array_column($orphans, 'file_count')),
            'bytes' => $bytes,
            'size' => $this->humanSize($bytes),
        ];

        $orphansPage = $this->paginateArray($orphans, $request, 25);

        return view('admin.orphaned-uploads.index', [
            'orphans' => $orphansPage,
            'totals' => $totals,
            'minAgeHours' => $minAgeHours,
            'search' => $search,
        ]);
    }

    public function show(string $eventId): View
    {
        abort_unless($this->isValidEventId($eventId), 404);

        $disk = Storage::disk('public');
        $dir = self::UPLOADS_ROOT.'/'.$eventId;

        abort_unless($disk->exists($dir), 404);

        abort_if($this->hasFormSubmission($eventId), 404, 'Este evento tiene un FormSubmission asociado.');

        $files = collect($disk->files($dir))
            ->map(fn ($path) => [
                'name' => basename($path),
                'path' => $path,
                'url' => $disk->url($path),
                'size' => $disk->size($path),
                'size_human' => $this->humanSize((int) $disk->size($path)),
                'is_image' => $this->isImage($path),
                'last_modified' => Carbon::createFromTimestamp($disk->lastModified($path)),
            ])
            ->sortBy('name')
            ->values();

        return view('admin.orphaned-uploads.show', [
            'eventId' => $eventId,
            'files' => $files,
            'createdAt' => $this->eventIdDate($eventId),
        ]);
    }

    public function destroy(string $eventId): RedirectResponse
    {
        abort_unless($this->isValidEventId($eventId), 404);
        abort_if($this->hasFormSubmission($eventId), 403, 'No se puede eliminar: existe un FormSubmission asociado.');

        $disk = Storage::disk('public');
        $dir = self::UPLOADS_ROOT.'/'.$eventId;

        if (! $disk->exists($dir)) {
            return redirect()
                ->route('admin.orphaned-uploads.index')
                ->with('error', 'El directorio ya no existe.');
        }

        $disk->deleteDirectory($dir);

        activity()
            ->causedBy(auth()->user())
            ->withProperties(['event_id' => $eventId, 'type' => 'warning'])
            ->log('eliminó upload huérfano');

        return redirect()
            ->route('admin.orphaned-uploads.index')
            ->with('success', "Directorio {$eventId} eliminado.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'min_age_hours' => 'required|integer|min:0|max:8760',
            'search' => 'nullable|string|max:255',
            'event_ids' => 'nullable|array',
            'event_ids.*' => 'string',
        ]);

        $minAgeHours = (int) $validated['min_age_hours'];
        $search = trim((string) ($validated['search'] ?? ''));
        $selectedIds = $validated['event_ids'] ?? [];

        $disk = Storage::disk('public');
        $deleted = 0;
        $skipped = 0;

        if (! empty($selectedIds)) {
            foreach ($selectedIds as $eventId) {
                if (! $this->isValidEventId($eventId) || $this->hasFormSubmission($eventId)) {
                    $skipped++;

                    continue;
                }
                $dir = self::UPLOADS_ROOT.'/'.$eventId;
                if ($disk->exists($dir) && $disk->deleteDirectory($dir)) {
                    $deleted++;
                } else {
                    $skipped++;
                }
            }
        } else {
            $orphans = $this->collectOrphans($minAgeHours, $search);
            foreach ($orphans as $o) {
                $dir = self::UPLOADS_ROOT.'/'.$o['event_id'];
                if ($disk->exists($dir) && $disk->deleteDirectory($dir)) {
                    $deleted++;
                } else {
                    $skipped++;
                }
            }
        }

        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'count' => $deleted,
                'skipped' => $skipped,
                'min_age_hours' => $minAgeHours,
                'selected' => ! empty($selectedIds),
                'type' => 'warning',
            ])
            ->log('eliminó uploads huérfanos en lote');

        $message = "Se eliminaron {$deleted} directorios huérfanos.";
        if ($skipped > 0) {
            $message .= " {$skipped} omitidos.";
        }

        return redirect()
            ->route('admin.orphaned-uploads.index', [
                'min_age_hours' => $minAgeHours,
                'search' => $search !== '' ? $search : null,
            ])
            ->with('success', $message);
    }

    /**
     * @return array<int, array{event_id: string, file_count: int, size_bytes: int, size_human: string, hidden_previews: int, last_modified: Carbon, created_at: ?Carbon, previews: array<int, string>}>
     */
    private function collectOrphans(int $minAgeHours, string $search): array
    {
        $disk = Storage::disk('public');
        $cutoff = now()->subHours(max(0, $minAgeHours));

        $directories = $disk->directories(self::UPLOADS_ROOT);

        $eventIds = [];
        foreach ($directories as $d) {
            $eventId = basename($d);
            if (! $this->isValidEventId($eventId)) {
                continue;
            }
            if ($search !== '' && ! str_contains($eventId, $search)) {
                continue;
            }
            $eventIds[] = $eventId;
        }

        if (empty($eventIds)) {
            return [];
        }

        $known = FormSubmission::query()
            ->whereIn('event_id', $eventIds)
            ->pluck('event_id')
            ->all();
        $knownSet = array_flip($known);

        $orphans = [];
        foreach ($eventIds as $eventId) {
            if (isset($knownSet[$eventId])) {
                continue;
            }
            $dir = self::UPLOADS_ROOT.'/'.$eventId;
            $files = $disk->files($dir);
            $lastModified = 0;
            $size = 0;
            $previews = [];
            foreach ($files as $f) {
                $lm = $disk->lastModified($f);
                if ($lm > $lastModified) {
                    $lastModified = $lm;
                }
                $size += $disk->size($f);
                if (count($previews) < 8 && $this->isImage($f)) {
                    $previews[] = $disk->url($f);
                }
            }
            $lastModifiedAt = $lastModified > 0
                ? Carbon::createFromTimestamp($lastModified)
                : Carbon::createFromTimestamp((int) $disk->lastModified($dir));

            if ($lastModifiedAt->greaterThan($cutoff)) {
                continue;
            }

            $orphans[] = [
                'event_id' => $eventId,
                'file_count' => count($files),
                'size_bytes' => $size,
                'size_human' => $this->humanSize($size),
                'hidden_previews' => max(0, count($files) - count($previews)),
                'last_modified' => $lastModifiedAt,
                'created_at' => $this->eventIdDate($eventId),
                'previews' => $previews,
            ];
        }

        usort($orphans, fn ($a, $b) => $b['last_modified']->timestamp <=> $a['last_modified']->timestamp);

        return $orphans;
    }

    /**
     * Byte counts as the panel shows them: KB up to a megabyte, MB above.
     */
    private function humanSize(int $bytes): string
    {
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1048576, 2).' MB';
    }

    private function isImage(string $path): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', $path);
    }

    private function isValidEventId(string $eventId): bool
    {
        return (bool) preg_match('/^\d{8}-[A-Z]{2}-[A-Za-z0-9]{20}$/', $eventId);
    }

    private function hasFormSubmission(string $eventId): bool
    {
        return FormSubmission::query()->where('event_id', $eventId)->exists();
    }

    private function eventIdDate(string $eventId): ?Carbon
    {
        if (! preg_match('/^(\d{4})(\d{2})(\d{2})-/', $eventId, $m)) {
            return null;
        }

        try {
            return Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginateArray(array $items, Request $request, int $perPage): LengthAwarePaginator
    {
        $page = max(1, (int) $request->input('page', 1));
        $offset = ($page - 1) * $perPage;
        $sliced = array_slice($items, $offset, $perPage);

        return new LengthAwarePaginator(
            $sliced,
            count($items),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
