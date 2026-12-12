<?php

namespace App\Jobs;

use App\Actions\GeneratePostSeoDescription;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Throwable;

/**
 * Generates and stores search-engine-friendly copy for a single pet post.
 */
class GeneratePostSeoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Seconds the worker allows before killing the job. Sits comfortably above
     * the agent's own HTTP timeout so a call still in flight is never cut off.
     */
    public int $timeout;

    public function __construct(
        public LostPet|FoundPet|SeenPet $post,
        public bool $force = false,
        public bool $throwOnFailure = false,
    ) {
        $this->timeout = (int) config('biz.poster_studio.ai_timeout', 90) + 60;
    }

    public function handle(GeneratePostSeoDescription $generator): void
    {
        $post = $this->post->fresh();

        if ($post === null) {
            return;
        }

        if (! $this->force && $post->seo_generated_at !== null) {
            return;
        }

        if ($post->petable === null || $post->location === null) {
            logger()->info("Skipping SEO generation for post {$post->getKey()}: missing pet or location.");

            return;
        }

        $result = $generator->execute($post);

        if (! $result['ai_used']) {
            $message = 'No se pudo generar la descripción SEO'
                .(! empty($result['error']) ? ': '.$result['error'] : ' (IA no disponible).');

            if ($this->throwOnFailure) {
                throw new RuntimeException($message);
            }

            logger()->warning("GeneratePostSeoJob skipped for post {$post->getKey()}: {$message}");

            return;
        }

        $post->forceFill([
            'seo_title' => $result['seo_title'],
            'seo_description' => $result['seo_description'],
            'seo_body' => $result['seo_body'],
            'seo_generated_at' => now(),
        ])->save();
    }

    /**
     * Record why the job could not produce copy so operators can see it in the
     * logs and failed_jobs table (interactive callers get the reason directly).
     */
    public function failed(Throwable $exception): void
    {
        logger()->error(
            "GeneratePostSeoJob failed for post {$this->post->getKey()}: ".$exception->getMessage()
        );
    }
}
