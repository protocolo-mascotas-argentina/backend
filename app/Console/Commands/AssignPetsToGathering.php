<?php

namespace App\Console\Commands;

use App\Models\Gathering;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Console\Command;

class AssignPetsToGathering extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:assign-pets-to-gathering
                            {gathering : The gathering ID}
                            {pets : Comma-separated list of pet IDs (MMN)}
                            {--assigned-by= : User ID who is assigning (defaults to first admin)}
                            {--status=active : Status (active, completed, withdrawn)}
                            {--notes= : Optional notes for the assignment}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign multiple lost pets to a gathering';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $gatheringId = $this->argument('gathering');
        $petIdsString = $this->argument('pets');
        $status = $this->option('status');
        $notes = $this->option('notes');

        // Validate status
        if (! in_array($status, ['active', 'completed', 'withdrawn'])) {
            $this->error("Invalid status: {$status}. Must be one of: active, completed, withdrawn");

            return self::FAILURE;
        }

        // Find gathering
        $gathering = Gathering::find($gatheringId);

        if (! $gathering) {
            $this->error("Gathering not found with ID: {$gatheringId}");

            return self::FAILURE;
        }

        $this->info("Found gathering: {$gathering->name} (ID: {$gathering->id})");

        // Determine who is assigning
        $assignedById = $this->option('assigned-by');

        if ($assignedById) {
            $assignedBy = User::find($assignedById);

            if (! $assignedBy) {
                $this->error("User not found with ID: {$assignedById}");

                return self::FAILURE;
            }
        } else {
            // Use first admin of the gathering
            $assignedBy = $gathering->admins()->first();

            if (! $assignedBy) {
                $this->error('No admins found for this gathering and no user specified with --assigned-by');

                return self::FAILURE;
            }

            $this->info("Using gathering admin: {$assignedBy->name} (ID: {$assignedBy->id})");
        }

        // Parse pet IDs
        $petIds = array_map('trim', explode(',', $petIdsString));
        $petIds = array_filter($petIds); // Remove empty values
        $petIds = array_unique($petIds); // Remove duplicates

        if (empty($petIds)) {
            $this->error('No valid pet IDs provided');

            return self::FAILURE;
        }

        $this->info('Processing '.count($petIds).' pet ID(s)...');
        $this->newLine();

        $stats = [
            'assigned' => 0,
            'skipped' => 0,
            'not_found' => 0,
            'not_lost' => 0,
        ];

        foreach ($petIds as $petId) {
            $this->info("Processing MMN {$petId}...");

            // Find pet
            $pet = Pet::find($petId);

            if (! $pet) {
                $this->warn("  ✗ Pet not found with MMN: {$petId}");
                $stats['not_found']++;

                continue;
            }

            // Check if it's a lost pet
            $lostPet = $pet->lostPet;

            if (! $lostPet) {
                $this->warn("  ✗ Pet {$pet->name} (MMN {$petId}) is not a lost pet");
                $stats['not_lost']++;

                continue;
            }

            // Check if already assigned
            if ($gathering->lostPets()->where('lost_pet_id', $lostPet->id)->exists()) {
                $this->warn("  ○ Pet {$pet->name} (MMN {$petId}) is already assigned to this gathering");
                $stats['skipped']++;

                continue;
            }

            // Assign the pet to the gathering
            $gathering->lostPets()->attach($lostPet->id, [
                'assigned_by' => $assignedBy->id,
                'status' => $status,
                'notes' => $notes,
                'assigned_at' => now(),
            ]);

            // Log activity
            activity()
                ->performedOn($lostPet)
                ->causedBy($assignedBy)
                ->withProperties([
                    'gathering_id' => $gathering->id,
                    'gathering_name' => $gathering->name,
                    'pet_id' => $pet->id,
                    'pet_name' => $pet->name,
                    'status' => $status,
                    'notes' => $notes,
                    'assigned_via' => 'command',
                ])
                ->log("asignó mascota a la agrupación {$gathering->name}");

            $this->info("  ✓ Successfully assigned {$pet->name} (MMN {$petId})");
            $stats['assigned']++;
        }

        $this->newLine();

        // Display summary
        $this->info('Assignment complete!');
        $this->table(
            ['Result', 'Count'],
            [
                ['Successfully Assigned', $stats['assigned']],
                ['Already Assigned (Skipped)', $stats['skipped']],
                ['Not Found', $stats['not_found']],
                ['Not a Lost Pet', $stats['not_lost']],
                ['Total Processed', count($petIds)],
            ]
        );

        if ($stats['assigned'] > 0) {
            $this->info('All assignments have been logged in the activity log.');
        }

        return self::SUCCESS;
    }
}
