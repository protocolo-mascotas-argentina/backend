<?php

namespace App\Jobs\External;

use App\Models\ExternalPost;
use App\Models\Pet;
use App\Services\HuellarPetPatchService;
use App\Services\HuellarService;
use App\Utils\Enums\ExternalPostStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Enriches the imported post's {@see Pet} with photo-derived detail
 * from Huellar (fine-grained physical attributes) and applies the standard
 * Huellar patches. This is the final pipeline stage; the pet is now fully
 * comparable by the matching engine.
 */
class EnrichExternalPetHuellarJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $externalPostId) {}

    public function handle(HuellarService $huellar, HuellarPetPatchService $patchService): void
    {
        $post = ExternalPost::with('pet')->find($this->externalPostId);

        if ($post === null || $post->pet === null) {
            return;
        }

        try {
            $result = $huellar->fetchDetails($post->pet);

            if ($result['success']) {
                $post->pet->huellar_details = $result['data'];
                $post->pet->save();

                foreach (array_keys($patchService->listAvailablePatches()) as $patchKey) {
                    $patchService->applyPatch($post->pet, $patchKey);
                }
            } else {
                Log::warning("Huellar enrichment skipped for ExternalPost #{$post->id}: {$result['error']}");
            }

            $post->markStatus(ExternalPostStatus::Enriched);
        } catch (\Throwable $e) {
            Log::error("Failed enriching ExternalPost #{$post->id} via Huellar: {$e->getMessage()}");
            // Non-fatal: the post is already usable for matching without Huellar detail.
            $post->markStatus(ExternalPostStatus::Enriched, 'Huellar: '.$e->getMessage());
        }
    }
}
