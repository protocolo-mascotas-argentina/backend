<?php

namespace App\Services\Links;

use App\Models\FoundPet;
use App\Models\Link;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\LinkSource;
use App\Utils\Enums\LinkStatus;
use App\Utils\Enums\LinkVisibility;

/**
 * Single door for putting an external link on a post. Whatever the origin —
 * intake form, owner, staff, importer — the url is normalized, classified and
 * judged here, so no caller can create a link that skips the safety rules.
 */
class PostLinkService
{
    public function __construct(private LinkSafetyService $safety) {}

    public function add(LostPet|FoundPet|SeenPet $post, string $url, ?string $name, LinkSource $source, ?User $user = null): ?Link
    {
        $normalized = $this->safety->normalize($url);

        if ($normalized === null) {
            return null;
        }

        $platform = $this->safety->classify($normalized);
        $verdict = $this->safety->evaluate($normalized);

        $existing = $post->links()->withTrashed()->where('url', $normalized)->first();

        if ($existing instanceof Link) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->fill([
                'name' => $name ?: $existing->name,
                'platform' => $platform,
            ])->save();

            return $existing;
        }

        return $post->links()->create([
            'name' => $name ?: $platform->label(),
            'url' => $normalized,
            'platform' => $platform,
            'status' => $verdict['status'],
            'visibility' => $verdict['visibility'],
            'source' => $source,
            'created_by_user_id' => $user?->id,
        ]);
    }

    public function countFor(LostPet|FoundPet|SeenPet $post): int
    {
        return $post->links()->count();
    }

    public function hasRoom(LostPet|FoundPet|SeenPet $post): bool
    {
        return $this->countFor($post) < (int) config('links.max_per_post', 6);
    }

    /**
     * Bring every link on one case up to the current rules: canonical url,
     * platform derived from the host, safety verdict re-run, and duplicates of
     * the same destination folded into one row (clicks kept).
     *
     * Rows a moderator already ruled on keep their verdict unless `$force`.
     * With `$dryRun` nothing is written — the same report comes back, so an
     * operator can see the outcome before committing to it.
     *
     * @return array<int, array{id: int, url: string, actions: array<int, string>, status: string}>
     */
    public function repair(LostPet|FoundPet|SeenPet $post, bool $force = false, bool $dryRun = false): array
    {
        $report = [];

        /** @var array<string, Link> $keepers */
        $keepers = [];

        foreach ($post->links()->orderBy('id')->get() as $link) {
            $actions = [];
            $normalized = $this->safety->normalize((string) $link->url);

            if ($normalized === null) {
                if (! $link->status->isUnsafe()) {
                    $actions[] = 'url ilegible: marcado como rechazado';

                    if (! $dryRun) {
                        $link->fill([
                            'status' => LinkStatus::UNSAFE,
                            'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
                        ])->save();
                    }
                }

                $report[] = $this->reportRow($link, $actions);

                continue;
            }

            if (isset($keepers[$normalized])) {
                $keeper = $keepers[$normalized];
                $actions[] = "duplicado de #{$keeper->id}: fusionado";

                if (! $dryRun) {
                    $keeper->forceFill([
                        'clicks' => (int) $keeper->clicks + (int) $link->clicks,
                    ])->saveQuietly();

                    $link->delete();
                }

                $report[] = $this->reportRow($link, $actions);

                continue;
            }

            $keepers[$normalized] = $link;

            $attributes = [];

            if ((string) $link->url !== $normalized) {
                $attributes['url'] = $normalized;
                $actions[] = 'url normalizada';
            }

            $platform = $this->safety->classify($normalized);

            if ($link->platform !== $platform) {
                $attributes['platform'] = $platform;
                $actions[] = 'plataforma: '.$platform->label();
            }

            if ($force || $link->reviewed_at === null) {
                $verdict = $this->safety->evaluate($normalized);

                if ($link->status !== $verdict['status'] || $link->visibility !== $verdict['visibility']) {
                    $attributes['status'] = $verdict['status'];
                    $attributes['visibility'] = $verdict['visibility'];
                    $actions[] = 'estado: '.$link->status->label().' → '.$verdict['status']->label();
                }
            }

            if ($attributes !== [] && ! $dryRun) {
                $link->fill($attributes)->save();
            }

            $report[] = $this->reportRow($link, $actions);
        }

        return $report;
    }

    /**
     * @param  array<int, string>  $actions
     * @return array{id: int, url: string, actions: array<int, string>, status: string}
     */
    private function reportRow(Link $link, array $actions): array
    {
        return [
            'id' => (int) $link->id,
            'url' => (string) $link->url,
            'actions' => $actions,
            'status' => $link->status->label(),
        ];
    }

    /**
     * Re-run the safety verdict on a link a moderator never touched. Used to
     * backfill rows created before the rules existed, or after the allowlist
     * changes.
     */
    public function reevaluate(Link $link): Link
    {
        $normalized = $this->safety->normalize((string) $link->url);

        if ($normalized === null) {
            $link->fill([
                'status' => LinkStatus::UNSAFE,
                'visibility' => LinkVisibility::VISIBILITY_PRIVATE,
            ])->save();

            return $link;
        }

        $verdict = $this->safety->evaluate($normalized);

        $link->fill([
            'url' => $normalized,
            'platform' => $this->safety->classify($normalized),
            'status' => $verdict['status'],
            'visibility' => $verdict['visibility'],
        ])->save();

        return $link;
    }
}
