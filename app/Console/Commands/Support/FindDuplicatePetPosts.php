<?php

namespace App\Console\Commands\Support;

use App\Services\Process\DuplicatePetFinder;
use Illuminate\Console\Command;

class FindDuplicatePetPosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:find-duplicate-pet-posts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Find duplicate pets';

    /**
     * Execute the console command.
     */
    public function handle(DuplicatePetFinder $duplicatePetFinder)
    {
        $pets = $duplicatePetFinder->getDetailedDuplicates();

        $this->info('ID;Species;Gender;Created At;Breed ID;Name;Lost');
        foreach ($pets as $pet) {
            $isLost = $pet->lostPet?->exists();
            if ($isLost === true) {
                $this->info("{$pet->id};{$pet->species};{$pet->gender};{$pet->created_at};{$pet->breed_id};{$pet->name};{$isLost}");
            }
        }

        $this->info('Done.');
    }
}
