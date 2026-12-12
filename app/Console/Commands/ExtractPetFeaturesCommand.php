<?php

namespace App\Console\Commands;

use App\Actions\ExtractPetFeatures;
use App\Jobs\ExtractPetFeaturesJob;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostVelita;
use App\Models\SeenPet;
use App\Services\PetFeatures\PetFeatureInputs;
use App\Settings\PetFeatureSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Extracts señas particulares in bulk. Idempotent: pets whose public photos
 * and description have not changed since their last run are skipped (even if
 * that run found nothing), so running it again only picks up new or changed
 * cases. `--limit` is required unless one pet is named, so nobody spends the
 * whole budget by accident.
 *
 * Order, most active first: posts with a velita burning now (more velitas in
 * the last 30 days first), then by the owner's last sign of life, newest
 * first. Sightings carry neither and slot in by their creation date.
 */
class ExtractPetFeaturesCommand extends Command
{
    private const VELITA_WINDOW_DAYS = 30;

    /**
     * @var string
     */
    protected $signature = 'app:extract-pet-features
        {--pet= : Only this pet id}
        {--kind= : Only lost, found or seen posts}
        {--heartbeat-days=90 : Only posts with owner activity (or created, for sightings) within this many days}
        {--include-closed : Also take posts that are no longer active}
        {--missing : Only pets never extracted}
        {--stale : Only pets whose photos or description changed since their last run}
        {--force : Re-extract even when nothing changed}
        {--limit= : Maximum pets to process (required unless --pet)}
        {--sync : Run inline instead of queueing one job per pet}
        {--dry-run : List the pets that would be processed, in order, and exit}';

    /**
     * @var string
     */
    protected $description = 'Extract señas particulares (team-only distinctive features) with AI';

    public function handle(ExtractPetFeatures $extractor, PetFeatureInputs $inputs, PetFeatureSettings $settings): int
    {
        if (! $settings->enabled && ! $this->option('dry-run')) {
            $this->error('Las señas particulares están deshabilitadas. Activalas en /admin/sistema/senas antes de extraer.');

            return self::FAILURE;
        }

        $limit = (int) $this->option('limit');

        if ($this->option('pet') === null && $limit < 1) {
            $this->error('Indicá --limit=N (o --pet=ID): cada mascota es una llamada paga a la IA.');

            return self::FAILURE;
        }

        $queue = $this->queue($inputs);

        if ($limit > 0) {
            $queue = $queue->take($limit);
        }

        if ($queue->isEmpty()) {
            $this->info('No hay mascotas para procesar.');

            return self::SUCCESS;
        }

        $this->info($queue->count().' mascotas para procesar.');

        foreach ($queue as $entry) {
            $label = 'Mascota #'.$entry['pet']->getKey().' ('.$entry['reason'].')';

            if ($this->option('dry-run')) {
                $this->line($label);

                continue;
            }

            if (! $this->option('sync')) {
                ExtractPetFeaturesJob::dispatch($entry['pet'], (bool) $this->option('force'));
                $this->line("{$label}: en cola");

                continue;
            }

            $result = $extractor->execute($entry['pet'], force: (bool) $this->option('force'));
            $this->line("{$label}: {$result['status']}, {$result['saved']} señas".($result['error'] !== null ? " — {$result['error']}" : ''));
        }

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, array{pet: Pet, reason: string}>
     */
    private function queue(PetFeatureInputs $inputs): Collection
    {
        $entries = $this->posts()
            ->filter(fn (array $entry): bool => $entry['pet'] !== null)
            ->unique(fn (array $entry): int => (int) $entry['pet']->getKey());

        if ($this->option('missing')) {
            $entries = $entries->filter(fn (array $entry): bool => $entry['pet']->features_extracted_at === null);
        }

        if ($this->option('stale')) {
            $entries = $entries->filter(fn (array $entry): bool => $inputs->isStale($entry['pet']));
        }

        if (! $this->option('force')) {
            $entries = $entries->reject(fn (array $entry): bool => $entry['pet']->features_extracted_at !== null
                && $entry['pet']->features_fingerprint === $inputs->fingerprint($entry['pet']));
        }

        return $entries
            ->sort(fn (array $a, array $b): int => [$b['lit'], $b['velitas'], $b['activity']->getTimestamp()]
                <=> [$a['lit'], $a['velitas'], $a['activity']->getTimestamp()])
            ->map(fn (array $entry): array => ['pet' => $entry['pet'], 'reason' => $this->reason($entry)])
            ->values();
    }

    /**
     * @return Collection<int, array{pet: ?Pet, lit: bool, velitas: int, activity: Carbon}>
     */
    private function posts(): Collection
    {
        $kinds = match ($this->option('kind')) {
            'lost' => [LostPet::class],
            'found' => [FoundPet::class],
            'seen' => [SeenPet::class],
            default => [LostPet::class, FoundPet::class, SeenPet::class],
        };

        $since = now()->subDays(max(1, (int) $this->option('heartbeat-days')));
        $velitas = $this->velitaStats();

        return collect($kinds)->flatMap(function (string $model) use ($since, $velitas): Collection {
            $query = $model::query()->with('petable');

            if ($this->option('pet') !== null) {
                $query->where('petable_type', Pet::class)->where('petable_id', (int) $this->option('pet'));
            } else {
                if (! $this->option('include-closed')) {
                    $query->where('status', PostStatus::ACTIVE->value);
                }

                $model === SeenPet::class
                    ? $query->where('created_at', '>=', $since)
                    : $query->where(fn ($query) => $query
                        ->where('last_heartbeat_at', '>=', $since)
                        ->orWhere(fn ($query) => $query->whereNull('last_heartbeat_at')->where('created_at', '>=', $since)));
            }

            return $query->get()->map(function (LostPet|FoundPet|SeenPet $post) use ($velitas): array {
                $stats = $velitas[$post->getMorphClass().':'.$post->getKey()] ?? null;
                $pet = $post->petable instanceof Pet ? $post->petable : null;

                return [
                    'pet' => $pet,
                    'lit' => $stats !== null && $stats['lit'],
                    'velitas' => $stats['count'] ?? 0,
                    'activity' => $post instanceof SeenPet ? $post->created_at : ($post->lastHeartbeatAt() ?? $post->created_at),
                ];
            });
        });
    }

    /**
     * Velitas lit per post in the window, and whether one burns now.
     *
     * @return array<string, array{count: int, lit: bool}>
     */
    private function velitaStats(): array
    {
        return PostVelita::query()
            ->where('lit_at', '>=', now()->subDays(self::VELITA_WINDOW_DAYS))
            ->get(['post_type', 'post_id', 'burns_out_at'])
            ->groupBy(fn (PostVelita $velita): string => $velita->post_type.':'.$velita->post_id)
            ->map(fn (Collection $group): array => [
                'count' => $group->count(),
                'lit' => $group->contains(fn (PostVelita $velita): bool => $velita->isLit()),
            ])
            ->all();
    }

    /**
     * @param  array{pet: ?Pet, lit: bool, velitas: int, activity: Carbon}  $entry
     */
    private function reason(array $entry): string
    {
        $parts = [];

        if ($entry['lit']) {
            $parts[] = 'velita encendida ×'.$entry['velitas'];
        }

        $parts[] = 'actividad '.$entry['activity']->toDateString();

        return implode(', ', $parts);
    }
}
