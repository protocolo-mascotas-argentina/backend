<?php

namespace App\Traits;

use Illuminate\Support\Carbon;

/**
 * Exposes AI-generated SEO copy for a pet post, falling back to the model's
 * hand-built title and description when no generated copy is stored yet.
 *
 * Consuming models must implement getPostTitle() and getPostDescription().
 *
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $seo_body
 * @property Carbon|null $seo_generated_at
 * @property Carbon|null $seo_edited_at
 */
trait HasSeoContent
{
    public function seoTitle(): string
    {
        $title = trim((string) $this->seo_title);

        return $title !== '' ? $title : $this->getPostTitle();
    }

    public function seoDescription(): string
    {
        $description = trim((string) $this->seo_description);

        return $description !== '' ? $description : $this->getPostDescription();
    }

    public function seoBody(): ?string
    {
        $body = trim((string) $this->seo_body);

        return $body !== '' ? $body : null;
    }

    /**
     * Parse the generated body into its fixed sections for rendering.
     *
     * @return array<int, array{heading: string, text: string}>
     */
    public function seoBodySections(): array
    {
        $body = $this->seoBody();

        if ($body === null) {
            return [];
        }

        $headings = ['Descripción', 'Características distintivas', 'Zona', 'Fecha'];
        $sections = [];
        $current = null;

        foreach (preg_split('/\R/u', $body) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $matched = null;
            foreach ($headings as $heading) {
                if (preg_match('/^'.preg_quote($heading, '/').'\s*:?$/iu', $line)) {
                    $matched = $heading;
                    break;
                }
            }

            if ($matched !== null) {
                if ($current !== null) {
                    $sections[] = $current;
                }
                $current = ['heading' => $matched, 'text' => ''];

                continue;
            }

            if ($current === null) {
                $current = ['heading' => '', 'text' => ''];
            }

            $current['text'] = trim($current['text'].' '.$line);
        }

        if ($current !== null) {
            $sections[] = $current;
        }

        return array_values(array_filter($sections, fn (array $s): bool => $s['text'] !== ''));
    }

    public function hasSeoContent(): bool
    {
        return $this->seo_generated_at !== null;
    }

    /**
     * True when a moderator corrected the copy by hand, which regenerating
     * with the AI would discard.
     */
    public function hasEditedSeoContent(): bool
    {
        return $this->seo_edited_at !== null;
    }
}
