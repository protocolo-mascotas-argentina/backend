<?php

namespace App\Services\WebSearch;

use App\Ai\Agents\WebPetSearchAgent;
use App\Ai\Tools\WebPetSearchTool;
use App\Contracts\WebSearchable;
use App\Enums\AiUsageContext;
use App\Enums\WebSearchIntent;
use App\Enums\WebSightingStatus;
use App\Models\Pet;
use App\Models\WebSearchHit;
use App\Models\WebSearchImage;
use App\Models\WebSearchRun;
use App\Models\WebSighting;
use App\Notifications\HighConfidenceWebSightingFound;
use App\Services\Ai\AiUsageRecorder;
use App\Utils\Enums\Gender;
use App\Utils\Enums\Species;
use App\Utils\WebResultClassifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Orchestrates a single web-search objective ({@see WebSearchIntent}) for a pet
 * post: builds an intent-specific search context, runs the matching
 * {@see WebPetSearchAgent}, and persists vetted candidates as {@see WebSighting}
 * records awaiting human review.
 */
class FindPetOnWebService
{
    public function __construct(
        private AiUsageRecorder $usageRecorder,
        private WebSearchHitCollector $collector,
    ) {}

    /**
     * Run the web search for one intent and persist any candidates found. When a
     * {@see WebSearchRun} is provided, the invocation's token and Tavily cost is
     * recorded against it.
     *
     * @return Collection<int, WebSighting>
     */
    public function run(WebSearchable $post, WebSearchIntent $intent, ?WebSearchRun $run = null): Collection
    {
        $pet = $post->webSearchPet();

        if (! $pet instanceof Pet) {
            return collect();
        }

        $this->collector->flush();

        $response = $this->agent($intent)->prompt($this->buildContext($post, $intent));

        $this->usageRecorder->record(AiUsageContext::WebSearch, $response, $run, WebPetSearchTool::NAME);

        $candidates = (array) ($response->toArray()['candidates'] ?? []);

        $sightings = $this->storeCandidates($pet, $intent, $candidates);

        if ($run instanceof WebSearchRun) {
            $this->recordHits($run, $pet, $sightings);
        }

        return $sightings;
    }

    /**
     * Persist the raw web results and image URLs the search surfaced against this
     * run, so operators can scrutinize what came back and preview the related
     * photos. Marks hits the LLM promoted to a {@see WebSighting} candidate, and
     * de-duplicates images by URL.
     *
     * @param  Collection<int, WebSighting>  $sightings
     */
    private function recordHits(WebSearchRun $run, Pet $pet, Collection $sightings): void
    {
        $promoted = $sightings
            ->map(fn (WebSighting $sighting): string => WebSighting::hashUrl($sighting->url))
            ->flip();

        $seenHits = [];

        foreach ($this->collector->hits() as $hit) {
            $url = trim((string) ($hit['url'] ?? ''));
            $hash = WebSighting::hashUrl($url);

            if (! $this->isValidUrl($url) || isset($seenHits[$hash])) {
                continue;
            }

            $seenHits[$hash] = true;
            $meta = WebResultClassifier::classify($url);

            WebSearchHit::create([
                'web_search_run_id' => $run->id,
                'pet_id' => $pet->id,
                'query' => $this->clip($hit['query'] ?? null, 255),
                'title' => $this->clip($hit['title'] ?? null, 255),
                'url' => mb_substr($url, 0, 1024),
                'domain' => $this->clip($meta['domain'], 255),
                'platform' => $meta['platform'],
                'account' => $this->clip($meta['account'], 255),
                'score' => (float) ($hit['score'] ?? 0),
                'content' => $this->clip($hit['content'] ?? null, 2000),
                'promoted' => $promoted->has($hash),
            ]);
        }

        $seenImages = [];

        foreach ($this->collector->images() as $image) {
            $url = trim((string) ($image['url'] ?? ''));

            if (! $this->isValidUrl($url) || isset($seenImages[$url])) {
                continue;
            }

            $seenImages[$url] = true;

            WebSearchImage::create([
                'web_search_run_id' => $run->id,
                'pet_id' => $pet->id,
                'query' => $this->clip($image['query'] ?? null, 255),
                'image_url' => mb_substr($url, 0, 2048),
                'description' => $this->clip($image['description'] ?? null, 1000),
            ]);
        }
    }

    /**
     * Validate, filter and persist raw agent candidates. Deduplicates per pet and
     * intent by URL and drops anything below the confidence threshold.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return Collection<int, WebSighting>
     */
    public function storeCandidates(Pet $pet, WebSearchIntent $intent, array $candidates): Collection
    {
        $minConfidence = (int) config('biz.web_search.min_confidence', 60);

        return collect($candidates)
            ->map(fn ($candidate): ?WebSighting => $this->persist($pet, $intent, (array) $candidate, $minConfidence))
            ->filter()
            ->values();
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    private function persist(Pet $pet, WebSearchIntent $intent, array $candidate, int $minConfidence): ?WebSighting
    {
        $url = trim((string) ($candidate['url'] ?? ''));
        $confidence = (int) ($candidate['confidence'] ?? 0);

        if (! $this->isValidUrl($url) || $confidence < $minConfidence) {
            return null;
        }

        $extracted = (array) ($candidate['extracted'] ?? []);

        $sighting = WebSighting::updateOrCreate(
            [
                'pet_id' => $pet->id,
                'intent' => $intent->value,
                'url_hash' => WebSighting::hashUrl($url),
            ],
            [
                'url' => $url,
                'title' => $this->clip($candidate['title'] ?? null, 255),
                'snippet' => $this->clip($candidate['snippet'] ?? null, 500),
                'source' => $this->clip($candidate['source'] ?? null, 255),
                'confidence' => min(100, max(0, $confidence)),
                'matched' => array_values(array_filter((array) ($candidate['matched'] ?? []))),
                'extracted_name' => $this->clip($extracted['name'] ?? null, 255),
                'extracted_owner' => $this->clip($extracted['owner'] ?? null, 255),
                'extracted_contact' => $this->clip($extracted['contact'] ?? null, 255),
                'extracted_reward' => $this->clip($extracted['reward'] ?? null, 255),
                'status' => WebSightingStatus::Pending,
            ],
        );

        if ($sighting->wasRecentlyCreated) {
            $this->alertIfHighConfidence($sighting, $intent);
        }

        return $sighting;
    }

    /**
     * Notify the admin Telegram chat when a new, high-confidence candidate lands
     * for an intent that carries reunification signal, so reviewers don't need to
     * poll the review screen.
     */
    private function alertIfHighConfidence(WebSighting $sighting, WebSearchIntent $intent): void
    {
        if (! $intent->alerts()) {
            return;
        }

        $threshold = (int) config('biz.web_search.alert_confidence', 80);
        $chatId = config('services.telegram-bot-api.chat_id');

        if ($sighting->confidence < $threshold || empty($chatId)) {
            return;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new HighConfidenceWebSightingFound($sighting));
        } catch (\Throwable $e) {
            Log::warning('Failed to send web sighting alert: '.$e->getMessage());
        }
    }

    private function isValidUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && str_starts_with($url, 'http');
    }

    private function clip(mixed $value, int $length): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : mb_substr($value, 0, $length);
    }

    private function buildContext(WebSearchable $post, WebSearchIntent $intent): string
    {
        $pet = $post->webSearchPet();
        $location = $post->webSearchLocation();
        $date = $post->webSearchDate();

        $parts = array_filter([
            'Especie: '.$this->speciesWord($pet->species),
            $pet->breed ? 'Raza: '.$pet->breed : null,
            $pet->displayColors() ? 'Colores: '.$pet->displayColors() : null,
            $this->sizeWord($pet->size) ? 'Tamaño: '.$this->sizeWord($pet->size) : null,
            $this->genderWord($pet->gender) ? 'Sexo: '.$this->genderWord($pet->gender) : null,
            $pet->name ? 'Nombre: '.$pet->name : null,
            $location?->city ? 'Ciudad: '.$location->city : null,
            $location?->state ? 'Provincia: '.$location->state : null,
            $location?->zone ? 'Zona: '.$location->zone : null,
            $date ? 'Reportada alrededor de: '.$date->format('Y-m-d') : null,
        ]);

        return $this->contextHeadline($intent)."\n".implode("\n", $parts);
    }

    private function speciesWord(?string $species): string
    {
        return match ($species) {
            Species::CAT->value => 'gato',
            Species::DOG->value => 'perro',
            default => 'mascota',
        };
    }

    private function genderWord(?string $gender): ?string
    {
        return match ($gender) {
            Gender::MALE->value => 'macho',
            Gender::FEMALE->value => 'hembra',
            default => null,
        };
    }

    private function sizeWord(mixed $size): ?string
    {
        return match ((int) $size) {
            1 => 'mini/toy',
            2 => 'pequeño',
            3 => 'mediano',
            4 => 'grande',
            5 => 'gigante',
            default => null,
        };
    }

    private function contextHeadline(WebSearchIntent $intent): string
    {
        return match ($intent) {
            WebSearchIntent::Origin => 'Buscá en la web las publicaciones originales que la familia hizo sobre esta mascota perdida:',
            WebSearchIntent::SeenMatch => 'Buscá en la web avisos de terceros que vieron o tienen en tránsito una mascota similar a esta perdida:',
            WebSearchIntent::LostMatch => 'Buscá en la web la publicación del dueño que busca esta mascota (reportada como encontrada):',
        };
    }

    private function agent(WebSearchIntent $intent): WebPetSearchAgent
    {
        $class = $intent->agentClass();

        return new $class(
            (string) config('biz.web_search.ai_provider', 'openai'),
            (string) config('biz.web_search.ai_model', 'gpt-5'),
            (int) config('biz.web_search.max_steps', 6),
            (int) config('biz.web_search.ai_timeout', 120),
        );
    }
}
