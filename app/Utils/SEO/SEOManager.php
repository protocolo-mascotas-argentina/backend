<?php

namespace App\Utils\SEO;

use Artesaos\SEOTools\Traits\SEOTools as SEOToolsTrait;
use Illuminate\Support\Facades\Cache;

class SEOManager
{
    use SEOToolsTrait;

    public function apply(string $title, ?string $image = null, ?string $description = null): void
    {
        $title = config('seo.title', $title);
        $defaultDescription = config('seo.description', 'Buscador de mascotas perdidas y encontradas en Argentina');
        $siteName = config('seo.sitename', 'Misión Mascota');
        $locale = config('app.locale');
        $localeFallback = config('app.fallback_locale');
        $currentUrl = url()->current();
        $imageUrl = $image ?: asset('/storage/site/thumb-300x300.jpg');

        // Get canonical URL without pagination parameters
        $canonicalUrl = $this->getCanonicalUrl($currentUrl);

        $this->seo()->setTitle($title);
        $this->seo()->setDescription($description ?? $defaultDescription);
        $this->seo()->setCanonical($canonicalUrl);
        $this->seo()->opengraph()->setSiteName($siteName);
        $this->seo()->opengraph()->addProperty('type', 'article');
        $this->seo()->opengraph()->addProperty('locale', $this->normalizeLocale($locale));
        $this->seo()->opengraph()->addProperty('locale:alternate', $this->normalizeLocale($localeFallback));
        $this->seo()->opengraph()->addImage($imageUrl, $this->imageAttributes($imageUrl));
        $this->seo()->opengraph()->setUrl($canonicalUrl);
        $this->seo()->twitter()->setImage($imageUrl);
    }

    /**
     * Facebook rejects anything that is not language_TERRITORY, so a PHP
     * locale such as "es_AR.utf8" has to lose its charset suffix.
     */
    private function normalizeLocale(?string $locale): string
    {
        $locale = str_replace('-', '_', (string) $locale);
        $locale = strtok($locale, '.') ?: 'es';

        return substr($locale, 0, 5);
    }

    /**
     * Scrapers treat an image without dimensions as inferred, so publish them
     * whenever the file is one of ours and can be measured on disk.
     *
     * @return array{type?: string, width?: int, height?: int}
     */
    private function imageAttributes(string $imageUrl): array
    {
        $path = parse_url($imageUrl, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return [];
        }

        return Cache::remember(
            'seo:image-attributes:'.$path,
            now()->addDay(),
            function () use ($path): array {
                $file = public_path(urldecode($path));

                if (! is_file($file)) {
                    return [];
                }

                $size = @getimagesize($file);

                if ($size === false) {
                    return [];
                }

                return [
                    'type' => $size['mime'],
                    'width' => $size[0],
                    'height' => $size[1],
                ];
            }
        );
    }

    /**
     * Prevent indexing by search engines
     */
    public function noIndex(): void
    {
        $this->seo()->metatags()->addMeta('robots', 'noindex,nofollow');
    }

    /**
     * Get canonical URL without pagination parameters
     * For paginated content, canonical should point to page 1
     */
    private function getCanonicalUrl(string $url): string
    {
        $parsedUrl = parse_url($url);

        if (! isset($parsedUrl['query'])) {
            return $url;
        }

        parse_str($parsedUrl['query'], $queryParams);

        // Remove pagination parameter
        unset($queryParams['page']);

        // Rebuild URL without page parameter
        $canonicalUrl = $parsedUrl['scheme'].'://'.$parsedUrl['host'];

        if (isset($parsedUrl['port'])) {
            $canonicalUrl .= ':'.$parsedUrl['port'];
        }

        $canonicalUrl .= $parsedUrl['path'] ?? '/';

        // Add remaining query parameters if any
        if (! empty($queryParams)) {
            $canonicalUrl .= '?'.http_build_query($queryParams);
        }

        return $canonicalUrl;
    }
}
