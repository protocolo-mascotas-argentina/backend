<?php

namespace App\Services\Comparison;

use App\Jobs\ScoreEnginePhotoSimilarityJob;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Notifications\EnginePhotoCapReached;
use App\Settings\MatchingSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Starts photo similarity for an engine pair without waiting for apoyos, within
 * a daily budget kept apart for sightings and comparisons. Each pair is asked
 * for once; a burst of pairs on one post collapses into a single run.
 *
 * When a budget runs out the engine keeps working on structure alone, and the
 * team hears about it once that day.
 */
class EnginePhotoCheck
{
    /**
     * A pair is not asked for again within this window, whatever the outcome.
     */
    private const PAIR_MEMORY_DAYS = 7;

    /**
     * While a run for a post is pending, more pairs of it neither queue nor
     * count against the budget.
     */
    private const PENDING_MINUTES = 15;

    public function __construct(
        private readonly MatchingSettings $settings,
        private readonly MatchAlerter $alerter,
    ) {}

    public function requestFor(PetComparison|PetSightseeing $pair): bool
    {
        if (! config('biz.photo_similarity.enabled') || ! $this->alerter->wantsPhotoCheck($pair)) {
            return false;
        }

        $kind = $this->kind($pair);

        if (! Cache::add("engine-photo:pair:{$kind}:{$pair->getKey()}", true, now()->addDays(self::PAIR_MEMORY_DAYS))) {
            return false;
        }

        $post = $pair instanceof PetComparison ? $pair->foundPet : $pair->seenPet;

        if ($post === null) {
            return false;
        }

        if (! Cache::add("engine-photo:pending:{$post->getMorphClass()}:{$post->getKey()}", true, now()->addMinutes(self::PENDING_MINUTES))) {
            return true;
        }

        if ($this->usedToday($kind) >= $this->cap($kind)) {
            $this->warnCapReached($kind);

            return false;
        }

        Cache::add($this->counterKey($kind), 0, now()->endOfDay());
        Cache::increment($this->counterKey($kind));

        ScoreEnginePhotoSimilarityJob::dispatch($post);

        return true;
    }

    public function usedToday(string $kind): int
    {
        return (int) Cache::get($this->counterKey($kind), 0);
    }

    private function cap(string $kind): int
    {
        return $kind === 'sighting'
            ? $this->settings->sightingPhotoDailyCap
            : $this->settings->comparisonPhotoDailyCap;
    }

    private function kind(PetComparison|PetSightseeing $pair): string
    {
        return $pair instanceof PetSightseeing ? 'sighting' : 'comparison';
    }

    private function counterKey(string $kind): string
    {
        return "engine-photo:count:{$kind}:".now()->toDateString();
    }

    private function warnCapReached(string $kind): void
    {
        if (! Cache::add("engine-photo:cap-warned:{$kind}:".now()->toDateString(), true, now()->endOfDay())) {
            return;
        }

        $chatId = config('services.telegram-bot-api.chat_id');

        if (! $chatId) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new EnginePhotoCapReached($kind, $this->cap($kind)));
        } catch (\Exception $e) {
            logger()->error('Error enviando aviso de tope diario de fotos: '.$e->getMessage());
        }
    }
}
