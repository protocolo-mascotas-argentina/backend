<?php

namespace App\Services\QuickSearch;

use App\Ai\Agents\QuickSearchParserAgent;
use App\Enums\AiUsageContext;
use App\Enums\QuickSearchIntent;
use App\Models\QuickSearch;
use App\Services\Ai\AiUsageRecorder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Turns what a user typed into a {@see ParsedQuery}.
 *
 * Parses are cached per normalised text and per day (relative dates such as
 * "ayer" resolve against today), so repeating a search is free. When the model
 * fails or times out the search does not: a keyword reading of species, gender
 * and intent takes over and the result is flagged as simplified.
 */
class QueryParser
{
    public function __construct(
        private QuickSearchVocabulary $vocabulary,
        private AiUsageRecorder $usageRecorder,
    ) {}

    public static function normalize(string $text): string
    {
        return trim(preg_replace('/[\s_-]+/', ' ', Str::lower(Str::ascii($text))) ?? '');
    }

    public static function hash(string $text): string
    {
        return hash('sha256', self::normalize($text));
    }

    /**
     * Relative dates resolve against today, so a parse is only reused the
     * same day.
     */
    public static function cacheKey(string $text): string
    {
        return 'quick_search.parse:'.now()->format('Y-m-d').':'.self::hash($text);
    }

    public static function isCached(string $text): bool
    {
        return Cache::has(self::cacheKey($text));
    }

    public function parse(string $text, ?QuickSearch $subject = null): QueryParseResult
    {
        $key = self::cacheKey($text);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return new QueryParseResult(ParsedQuery::fromArray($cached), fromCache: true, fallback: false);
        }

        try {
            $parsed = $this->ask($text, $subject);
        } catch (\Throwable $e) {
            logger()->warning('Quick search parser failed, falling back to keywords: '.$e->getMessage());

            return new QueryParseResult($this->keywords($text), fromCache: false, fallback: true);
        }

        Cache::put($key, $parsed->toArray(), now()->addHours(max(1, (int) config('biz.quick_search.parse_cache_hours', 24))));

        return new QueryParseResult($parsed, fromCache: false, fallback: false);
    }

    private function ask(string $text, ?QuickSearch $subject): ParsedQuery
    {
        $agent = new QuickSearchParserAgent(
            now()->locale('es')->translatedFormat('l j \d\e F \d\e Y').' ('.now()->format('Y-m-d').')',
            $this->vocabulary->coatPalette(),
            $this->vocabulary->collarPalette(),
        );

        $response = $agent->prompt(Str::limit($text, 500));
        $this->usageRecorder->record(AiUsageContext::QuickSearch, $response, $subject);

        return $this->grounded(ParsedQuery::fromArray($response->toArray()), $text);
    }

    /**
     * Words a model writes when it has no place to give, which a geocoder
     * would still happily resolve to somewhere.
     */
    private const PLACEHOLDER_PLACES = ['desconocido', 'desconocida', 'no especificado', 'no especificada', 'no mencionado', 'sin especificar', 'ninguno', 'ninguna', 'n/a', 'na', 'none', 'unknown', 'argentina', 'todo el pais'];

    /**
     * Abbreviations people type, and the names a model expands them to.
     */
    private const PLACE_ALIASES = [
        'caba' => 'ciudad autonoma de buenos aires capital federal',
        'capital' => 'ciudad autonoma de buenos aires capital federal',
        'bsas' => 'buenos aires',
        'bs as' => 'buenos aires',
        'pba' => 'provincia de buenos aires',
        'gba' => 'gran buenos aires',
        'cba' => 'cordoba',
        'mdq' => 'mar del plata',
        'mdp' => 'mar del plata',
    ];

    /**
     * A place survives only if the user actually wrote it: at least one of its
     * words has to appear in the text. A search without a place is searched
     * country-wide, never around a place the model made up.
     */
    private function grounded(ParsedQuery $parsed, string $text): ParsedQuery
    {
        if ($parsed->place === null) {
            return $parsed;
        }

        $place = self::normalize($parsed->place);
        $haystack = ' '.self::normalize($text).' ';

        foreach (self::PLACE_ALIASES as $alias => $expansion) {
            if (preg_match('/\b'.preg_quote($alias, '/').'\b/', $haystack)) {
                $haystack .= $expansion.' ';
            }
        }

        $words = array_filter(
            preg_split('/[^a-z0-9]+/', $place) ?: [],
            fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, ['argentina', 'provincia', 'ciudad', 'barrio', 'partido', 'del', 'las', 'los'], true)
        );

        $mentioned = collect($words)->contains(fn (string $word): bool => str_contains($haystack, $word));

        if (in_array($place, self::PLACEHOLDER_PLACES, true) || ! $mentioned) {
            return ParsedQuery::fromArray(array_merge($parsed->toArray(), ['place' => null]));
        }

        return $parsed;
    }

    /**
     * The reading used when the model is unavailable: only what can be told
     * from a few words, never a guess about colours or size.
     */
    public function keywords(string $text): ParsedQuery
    {
        $normalized = ' '.self::normalize($text).' ';

        $species = match (true) {
            (bool) preg_match('/\b(perr[oa]s?|perrit[oa]s?|cachorr[oa]s?|can)\b/', $normalized) => 'D',
            (bool) preg_match('/\b(gat[oa]s?|gatit[oa]s?|michi|felin[oa])\b/', $normalized) => 'C',
            default => null,
        };

        $gender = match (true) {
            (bool) preg_match('/\b(perra|gata|gatita|hembra|perrita)\b/', $normalized) => 'F',
            (bool) preg_match('/\bmacho\b/', $normalized) => 'M',
            default => null,
        };

        $intent = match (true) {
            (bool) preg_match('/\b(perd[ií]|se (me )?perdio|se escapo|busco a mi|extravi)/', $normalized) => QuickSearchIntent::Lost,
            (bool) preg_match('/\b(encontr[eé]|rescat[eé]|tengo un|tengo una|en transito)/', $normalized) => QuickSearchIntent::Found,
            (bool) preg_match('/\b(vi |vimos|avist|anda suelt|deambula)/', $normalized) => QuickSearchIntent::Seen,
            default => null,
        };

        $collar = match (true) {
            (bool) preg_match('/\bsin collar\b/', $normalized) => false,
            (bool) preg_match('/\bcollar\b/', $normalized) => true,
            default => null,
        };

        return new ParsedQuery(
            intent: $intent,
            species: $species,
            gender: $gender,
            collar: $collar,
            idtag: preg_match('/\b(chapita|chapa|medalla)\b/', $normalized) ? true : null,
        );
    }
}
