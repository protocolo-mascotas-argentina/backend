<?php

namespace App\Jobs;

use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Services\Comparison\ComparisonThumbnail;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CleanupPetComparisonsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $startMemory = memory_get_usage();
        $startPeak = memory_get_peak_usage();

        $this->cleanupComparisons();
        $this->cleanupSightseeings();

        $endMemory = memory_get_usage();
        $endPeak = memory_get_peak_usage();

        logger()->info('CleanupPetComparisonsJob memory usage', [
            'start_memory_kb' => round($startMemory / 1024, 2),
            'end_memory_kb' => round($endMemory / 1024, 2),
            'peak_memory_kb' => round($endPeak / 1024, 2),
        ]);
    }

    private function cleanupComparisons(): void
    {
        PetComparison::where('updated_at', '<', Carbon::now()->subDays(3))
            ->with(['lostPet', 'foundPet'])
            ->chunkById(100, function ($comparisons) {
                foreach ($comparisons as $comparison) {
                    if ($comparison->lostPet?->status === PostStatus::REUNITED->value || $comparison->foundPet?->status === PostStatus::REUNITED->value) {
                        $this->logAndDeleteComparison($comparison, 'elimina comparación de encuentro por mascota reunida');
                    } elseif ($comparison->foundPet?->status === PostStatus::ADOPTED->value) {
                        $this->logAndDeleteComparison($comparison, 'elimina comparación de encuentro por mascota adoptada');
                    } elseif ($comparison->lostPet?->status === PostStatus::DECEASED->value) {
                        $this->logAndDeleteComparison($comparison, 'elimina comparación de encuentro por mascota fallecida', true);
                    } elseif ($comparison->lostPet?->status === PostStatus::DESISTED->value) {
                        $this->logAndDeleteComparison($comparison, 'elimina comparación de encuentro por búsqueda desistida');
                    }
                }
            });
    }

    private function cleanupSightseeings(): void
    {
        PetSightseeing::where('updated_at', '<', Carbon::now()->subDays(3))
            ->with(['lostPet', 'seenPet'])
            ->chunkById(100, function ($sightseeings) {
                foreach ($sightseeings as $sightseeing) {
                    if ($sightseeing->lostPet?->status === PostStatus::REUNITED->value || $sightseeing->seenPet?->status === PostStatus::REUNITED->value) {
                        $this->logAndDeleteSightseeing($sightseeing, 'eliminó comparación de avistaje por mascota reunida');
                    } elseif ($sightseeing->seenPet?->status === PostStatus::ADOPTED->value) {
                        $this->logAndDeleteSightseeing($sightseeing, 'eliminó comparación de avistaje por mascota adoptada');
                    } elseif ($sightseeing->lostPet?->status === PostStatus::DECEASED->value) {
                        $this->logAndDeleteSightseeing($sightseeing, 'eliminó comparación de avistaje por mascota fallecida', true);
                    } elseif ($sightseeing->lostPet?->status === PostStatus::DESISTED->value) {
                        $this->logAndDeleteSightseeing($sightseeing, 'eliminó comparación de avistaje por búsqueda desistida');
                    }
                }
            });
    }

    private function logAndDeleteComparison(PetComparison $comparison, string $message, bool $sensitive = false): void
    {
        info("Removing comparison COMP_ID={$comparison->id}");

        activity()
            ->withProperties([
                'type' => 'info',
                'sensitive' => $sensitive,
                'comparison_id' => $comparison->id,
            ])
            ->log($message);

        app(ComparisonThumbnail::class)->forget($comparison);

        $comparison->deleteQuietly();
    }

    private function logAndDeleteSightseeing(PetSightseeing $sightseeing, string $message, bool $sensitive = false): void
    {
        info("Removing sightseeing SIGHT_ID={$sightseeing->id}");

        activity()
            ->withProperties([
                'type' => 'info',
                'sensitive' => $sensitive,
                'sightseeing_id' => $sightseeing->id,
            ])
            ->log($message);

        $sightseeing->deleteQuietly();
    }
}
