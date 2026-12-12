<?php

namespace App\Services\SocialPosts;

use App\Models\PhotoLookup;
use App\Models\QuickSearch;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use App\Services\PhotoLookup\PhotoLookupRefused;
use App\Services\PhotoLookup\StartPhotoLookup;
use App\Services\QuickSearch\QuickSearchAccess;
use App\Services\QuickSearch\QuickSearchRefused;
use App\Services\QuickSearch\StartQuickSearch;
use App\Utils\Enums\Gender;

/**
 * "Analizar esta publicación" from the browser extension: a Facebook (or any)
 * post becomes a Buscador search, where the AI reads the text and the first
 * photo, plus a photo similarity search over all the photos once the species
 * is known. Each one is charged on its own, as on the site; a post that says
 * its case is over stops before anything is charged unless forced.
 */
class AnalyzeSocialPost
{
    public function __construct(
        private PostResolutionDetector $resolution,
        private QuickSearchAccess $quickSearchAccess,
        private StartQuickSearch $quickSearch,
        private StartPhotoLookup $photoLookup,
    ) {}

    public function analyze(User $user, SocialPostSearch $post): SocialPostAnalysis
    {
        $resolvedBy = $this->resolution->detect($post->text);

        if ($resolvedBy !== null && ! $post->force) {
            return new SocialPostAnalysis(resolvedBy: $resolvedBy);
        }

        [$search, $searchSkipped] = $this->runQuickSearch($user, $post);

        $species = $search?->parsedQuery()->species ?? $post->species;
        $gender = $search?->parsedQuery()->gender ?? Gender::UNDETERMINED->value;

        [$lookup, $lookupSkipped] = $this->runPhotoLookup($user, $post, $species, $gender);

        return new SocialPostAnalysis(
            resolvedBy: $resolvedBy,
            quickSearch: $search,
            quickSearchSkipped: $searchSkipped,
            photoLookup: $lookup,
            photoLookupSkipped: $lookupSkipped,
        );
    }

    /**
     * @return array{0: ?QuickSearch, 1: ?array{reason: string, message: string, url?: string}}
     */
    private function runQuickSearch(User $user, SocialPostSearch $post): array
    {
        if (! $this->quickSearchAccess->isVisibleTo($user)) {
            return [null, ['reason' => 'unavailable', 'message' => 'El buscador con inteligencia artificial todavía no está abierto para tu cuenta.']];
        }

        $text = $post->queryText();

        if (mb_strlen(trim($post->text)) < 8 && $post->group === null) {
            return [null, ['reason' => 'no_text', 'message' => 'La publicación no tiene texto para leer.']];
        }

        try {
            return [$this->quickSearch->start($user, $text, $post->images[0] ?? null, ExtensionAllowance::KEY), null];
        } catch (QuickSearchRefused $refused) {
            return [null, ['reason' => $refused->reason, 'message' => $refused->getMessage(), 'url' => route('quick-search.create')]];
        }
    }

    /**
     * @return array{0: ?PhotoLookup, 1: ?array{reason: string, message: string, url?: string}}
     */
    private function runPhotoLookup(User $user, SocialPostSearch $post, ?string $species, string $gender): array
    {
        if ($post->images === []) {
            return [null, ['reason' => 'no_photos', 'message' => 'La publicación no tiene fotos que podamos leer.']];
        }

        if (! config('biz.photo_similarity.enabled')) {
            return [null, ['reason' => 'unavailable', 'message' => 'La búsqueda por foto no está disponible ahora.']];
        }

        if ($species === null) {
            return [null, ['reason' => 'no_species', 'message' => 'No pudimos saber si es un perro o un gato. Elegilo y volvé a analizar para buscar por foto.']];
        }

        $draft = ['species' => $species, 'gender' => $gender, 'description' => null, 'source_url' => $post->sourceUrl];

        try {
            return [$this->photoLookup->start($user, $draft, $post->images, ExtensionAllowance::KEY), null];
        } catch (PhotoLookupRefused $refused) {
            return [null, ['reason' => $refused->reason, 'message' => $refused->getMessage(), 'url' => route('photo-lookup.create')]];
        }
    }
}
