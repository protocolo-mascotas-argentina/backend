<?php

namespace App\Services\Press;

use Illuminate\Support\Carbon;
use Illuminate\Support\Uri;

final readonly class PressArticle
{
    /**
     * @param  array<string, string>  $utm
     */
    public function __construct(
        public string $outlet,
        public string $title,
        public string $url,
        public Carbon $publishedAt,
        public ?string $thumbnail,
        public bool $featured,
        public string $kind = 'article',
        private array $utm = [],
    ) {}

    /**
     * @param  array{outlet: string, title: string, url: string, published_at: string, thumbnail?: string|null, featured?: bool, kind?: 'article'|'podcast'|'video'|'social'}  $attributes
     * @param  array<string, string>  $utm
     */
    public static function fromArray(array $attributes, array $utm = []): self
    {
        return new self(
            outlet: $attributes['outlet'],
            title: $attributes['title'],
            url: $attributes['url'],
            publishedAt: Carbon::parse($attributes['published_at']),
            thumbnail: $attributes['thumbnail'] ?? null,
            featured: (bool) ($attributes['featured'] ?? false),
            kind: $attributes['kind'] ?? 'article',
            utm: $utm,
        );
    }

    /**
     * The outbound link, tagged so the outlet can attribute the visit to us.
     */
    public function link(): string
    {
        return (string) Uri::of($this->url)->withQuery($this->utm);
    }

    /**
     * Null when the file is not shipped (the public repository leaves the outlets' images out).
     */
    public function thumbnailUrl(): ?string
    {
        if ($this->thumbnail === null || ! is_file(public_path($this->thumbnail))) {
            return null;
        }

        return asset($this->thumbnail);
    }

    /**
     * Podcasts and videos are conversations with us rather than a note about us.
     */
    public function isInterview(): bool
    {
        return in_array($this->kind, ['podcast', 'video'], true);
    }

    public function emoji(): string
    {
        return match ($this->kind) {
            'podcast' => '🎧',
            'video' => '🎬',
            'social' => '📱',
            default => '📰',
        };
    }

    /**
     * A tag shown next to the outlet for anything that is not a written article.
     */
    public function kindLabel(): ?string
    {
        return match ($this->kind) {
            'podcast' => 'Podcast',
            'video' => 'Video',
            'social' => 'Redes',
            default => null,
        };
    }

    public function actionLabel(): string
    {
        return match ($this->kind) {
            'podcast' => 'Escuchar',
            'video' => 'Ver video',
            'social' => 'Ver publicación',
            default => 'Leer nota',
        };
    }
}
