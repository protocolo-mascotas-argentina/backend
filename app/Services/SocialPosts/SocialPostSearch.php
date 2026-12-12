<?php

namespace App\Services\SocialPosts;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * What the browser extension read from a social media post: its text, the
 * group it was posted in, when, and up to a few photos. Author names,
 * profile pictures and comments are never sent.
 */
final readonly class SocialPostSearch
{
    /**
     * @param  array<int, UploadedFile>  $images
     */
    public function __construct(
        public string $text,
        public ?string $group = null,
        public ?string $postedOn = null,
        public ?string $sourceUrl = null,
        public ?string $species = null,
        public array $images = [],
        public bool $force = false,
    ) {}

    /**
     * The text the Buscador reads. The hints go first so they survive when a
     * long post is cut to the Buscador's length. The date is written out in
     * words: digits would be taken for a phone number and hidden.
     */
    public function queryText(): string
    {
        $hints = array_filter([
            match ($this->species) {
                'D' => 'Es un perro.',
                'C' => 'Es un gato.',
                default => null,
            },
            $this->group !== null ? 'Publicado en el grupo "'.$this->group.'".' : null,
            $this->postedOn !== null ? 'Fecha de la publicación: '.Carbon::parse($this->postedOn)->locale('es')->translatedFormat('j \\d\\e F \\d\\e Y').'.' : null,
        ]);

        return trim(implode(' ', [...$hints, preg_replace('/\s+/u', ' ', $this->text) ?? '']));
    }
}
