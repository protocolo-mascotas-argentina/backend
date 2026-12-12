<?php

namespace App\Console\Commands;

use App\Actions\RepairPetMedia as RepairPetMediaAction;
use App\Models\Pet;
use Illuminate\Console\Command;

class RepairPetMedia extends Command
{
    protected $signature = 'app:repair-pet-media
                            {pet? : The Pet ID (omit to scan every pet)}
                            {--chunk=200 : Number of pets to load per batch when scanning}';

    protected $description = 'Repair dangling pet images: import legacy photos into the media collection and regenerate any missing conversions';

    public function handle(RepairPetMediaAction $repairer): int
    {
        if ($this->argument('pet')) {
            return $this->repairSingle($repairer);
        }

        return $this->repairAll($repairer);
    }

    private function repairSingle(RepairPetMediaAction $repairer): int
    {
        $pet = Pet::find($this->argument('pet'));

        if (! $pet) {
            $this->error("Pet #{$this->argument('pet')} not found.");

            return self::FAILURE;
        }

        if (! $repairer->execute($pet)) {
            $this->warn("Nothing to repair for pet #{$pet->id}.");

            return self::SUCCESS;
        }

        $this->info("Media repaired for pet #{$pet->id}.");

        return self::SUCCESS;
    }

    private function repairAll(RepairPetMediaAction $repairer): int
    {
        $repaired = 0;
        $failed = 0;

        Pet::query()->chunkById((int) $this->option('chunk'), function ($pets) use ($repairer, &$repaired, &$failed): void {
            foreach ($pets as $pet) {
                try {
                    if ($repairer->execute($pet)) {
                        $repaired++;
                        $this->line("Repaired pet #{$pet->id}.");
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    $this->error("Failed to repair pet #{$pet->id}: {$e->getMessage()}");
                }
            }
        });

        $this->newLine();
        $this->info("Done. Repaired {$repaired} pet(s), {$failed} failure(s).");

        return self::SUCCESS;
    }
}
