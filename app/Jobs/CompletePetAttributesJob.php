<?php

namespace App\Jobs;

use App\Actions\CompletePetAttributes;
use App\Actions\RescanPetMatches;
use App\Models\Pet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Throwable;

/**
 * Completes a freshly posted pet's missing physical traits with AI so the
 * matching engine has something to compare on. Best effort: a pet the AI cannot
 * read stays in the moderator triage queue untouched.
 */
class CompletePetAttributesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    /**
     * Sits above the agent's own HTTP timeout so a call still in flight is
     * never cut off by the worker.
     */
    public int $timeout;

    /**
     * @param  array{source: string, estimates: array<string, array{payload: array<string, mixed>, confidence: int, reason: ?string}>}|null  $checkedEstimates  what the quick post form already asked the AI about these photos, written instead of asked again
     */
    public function __construct(
        public Pet $pet,
        public bool $force = false,
        public bool $throwOnFailure = false,
        public ?array $checkedEstimates = null,
    ) {
        $this->timeout = (int) config('biz.pet_attributes.ai_timeout', 90) + 60;
    }

    public function handle(CompletePetAttributes $completer): void
    {
        $pet = $this->pet->fresh();

        if ($pet === null) {
            return;
        }

        try {
            $this->complete($pet, $completer);
        } finally {
            app(RescanPetMatches::class)->execute($pet);
        }
    }

    private function complete(Pet $pet, CompletePetAttributes $completer): void
    {
        $checked = $this->checkedEstimates;

        $result = $checked !== null && ! $this->force
            ? $completer->applyEstimates($pet, $checked['estimates'], $checked['source'])
            : $completer->execute($pet, force: $this->force);

        if ($result['error'] !== null) {
            if ($this->throwOnFailure) {
                throw new RuntimeException($result['error']);
            }

            logger()->warning("CompletePetAttributesJob skipped for pet {$pet->getKey()}: {$result['error']}");

            return;
        }

        if ($result['changes'] === []) {
            return;
        }

        activity()
            ->performedOn($pet)
            ->withProperties([
                'type' => 'triage',
                'check' => 'ai_completion',
                'source' => $result['source'],
                'changes' => $result['changes'],
                'skipped' => $result['skipped'],
                'pending_checks' => $result['pending_checks'],
            ])
            ->log('completó datos de la mascota con IA');
    }

    public function failed(Throwable $exception): void
    {
        logger()->error(
            "CompletePetAttributesJob failed for pet {$this->pet->getKey()}: ".$exception->getMessage()
        );
    }
}
