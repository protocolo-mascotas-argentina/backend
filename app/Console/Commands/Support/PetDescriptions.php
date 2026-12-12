<?php

namespace App\Console\Commands\Support;

use App\Models\Pet;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PetDescriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:pet-descriptions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get pet descriptions';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $this->info('ID;Species;Gender;Created At;Breed ID;Name;Description');

        Pet::chunk(100, function ($pets) {
            $output = '';

            foreach ($pets as $pet) {
                $description = $this->sanitizeDescription($pet->description);

                $output .= "{$pet->id};{$pet->species};{$pet->gender};{$pet->created_at};{$pet->breed_id};{$pet->name};{$description}\n";
            }

            $this->info($output);
        });

        $this->info('Done.');
    }

    /**
     * Sanitize the description by removing unwanted characters.
     */
    private function sanitizeDescription(string $description): string
    {
        return Str::of($description)
            ->replaceMatches('/[\t\n\r;]+/', ' ')
            ->trim();
    }
}
