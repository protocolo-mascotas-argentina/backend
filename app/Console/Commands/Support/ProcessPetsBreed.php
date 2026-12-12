<?php

namespace App\Console\Commands\Support;

use App\Models\Breed;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\Species;
use Illuminate\Console\Command;

class ProcessPetsBreed extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-pets-breed {treshold=80}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process pets breed';

    protected $breeds = null;

    protected ?Breed $mestizoBreed = null;

    protected ?User $supportUser = null;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->breeds = Breed::whereSpecies(Species::DOG->value)->get();
        $treshold = intval($this->argument('treshold'));

        $this->mestizoBreed = Breed::where('name', 'Mestizo')->first();

        $supportEmail = config('biz.support_user_email');
        $this->supportUser = filled($supportEmail) ? User::where('email', $supportEmail)->first() : null;

        if ($this->mestizoBreed === null) {
            $this->error('No mestizo breed found');

            return Command::FAILURE;
        }

        Pet::whereNull('breed_id')
            ->whereSpecies(Species::DOG->value)
            ->chunk(100, function ($pets) use ($treshold) {
                foreach ($pets as $pet) {
                    $this->processPet($pet, $treshold);
                }
            });

        $this->info('Done processing large list of pets in chunks');

        return Command::SUCCESS;
    }

    private function processPet(Pet $pet, int $treshold = 80): void
    {
        $this->info("Processing pet ID='{$pet->id} NAME='{$pet->name}' BREED='{$pet->breed}'");
        $userInputBreed = strtolower($pet->breed);
        $genericBreedTerms = [
            'mestizo',
            'mestiza',
            'cruza',
            'callejera',
            'no tiene',
            'sin raza',
            'ninguna',
            'callejero',
            'tipo',
            'comun',
            'perro',
            'nada',
            'sn',
            ' de ',
        ];

        $isMixture = false;

        foreach ($genericBreedTerms as $term) {
            if (str_contains(strtolower($userInputBreed), $term) || empty($userInputBreed)) {
                $isMixture = true;
                $this->info(" Assigning 'Mestizo' breed to pet ID={$pet->id} based on generic breed term '{$term}'.");

                $confirmSave = $this->confirm('Would you like to save this assignment?');

                if ($confirmSave) {
                    $pet->breed_id = $this->mestizoBreed->id;
                    $pet->is_pure_bred = false;
                    $pet->save();
                    $this->info("Saved 'Mestizo' assignment for pet ID={$pet->id}");

                    activity()
                        ->causedBy($this->supportUser)
                        ->performedOn($pet)
                        ->withProperties(['type' => 'info'])
                        ->log("asoció con raza tipificada '{$this->mestizoBreed->name}' ({$this->mestizoBreed->id}) (via soporte)");

                    return;
                } else {
                    $this->info("Assignment canceled for pet ID={$pet->id}");
                }
                break;
            }
        }

        $bestMatch = null;
        $highestSimilarity = 0;

        foreach ($genericBreedTerms as $term) {
            $userInputBreed = str_ireplace($term, '', $userInputBreed);
        }

        $userInputBreed = trim($userInputBreed);

        foreach ($this->breeds as $breed) {
            similar_text($userInputBreed, strtolower($breed->name), $similarity);

            if ($similarity > $highestSimilarity) {
                $highestSimilarity = $similarity;
                $bestMatch = $breed;
            }
        }

        if ($bestMatch && $highestSimilarity >= $treshold) {
            $pet->breed_id = $bestMatch->id;

            $pet->is_pure_bred = ! $isMixture;

            $this->info(' Possible breed Match');
            $this->info(" ID='{$pet->id}' '{$pet->breed}' vs '{$bestMatch->name}' with similarity of {$highestSimilarity}%");
            $saveConfirmed = $this->confirm('Save?');
            if ($saveConfirmed === true) {
                $pet->save();
                $this->info(' Saved');

                activity()
                    ->causedBy($this->supportUser)
                    ->performedOn($pet)
                    ->withProperties(['type' => 'info'])
                    ->log("asoció con raza tipificada '{$bestMatch->name}' ({$bestMatch->id}) (via soporte)");
            }
        } else {
            $this->info(" No close match found for breed: {$userInputBreed}");
        }
    }
}
