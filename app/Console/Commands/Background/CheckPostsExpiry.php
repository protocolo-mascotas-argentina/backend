<?php

namespace App\Console\Commands\Background;

use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckPostsExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-posts-expiry';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check and flag expiry dates for Lost Pets';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        LostPet::whereNull('expires_at')->chunkById(100, function ($lostPets) {
            foreach ($lostPets as $lostPet) {
                $user = $lostPet->user;

                if ($user instanceof User && $user->hasRole('volunteer')) {
                    $lostPet->update([
                        'expires_at' => Carbon::now(),
                        'status' => PostStatus::EXPIRED->value,
                    ]);

                    logger()->info("LOST PET ID DETERMINED EXPIRED = '{$lostPet->id}'");
                    $this->info("LOST PET ID DETERMINED EXPIRED = {$lostPet->id}");
                } elseif ($user instanceof User && ! $user->hasRole('volunteer')) {
                    $lostPet->update([
                        'expires_at' => Carbon::now()->addDays(30),
                    ]);

                    logger()->info("LOST PET ID MARKED TO EXPIRE IN 30d LOST_ID='{$lostPet->id}'");
                    $this->info("LOST PET ID MARKED TO EXPIRE IN 30d LOST_ID={$lostPet->id}");
                } elseif (is_null($user)) {
                    $lostPet->update([
                        'expires_at' => Carbon::now()->addDays(15),
                    ]);

                    logger()->info("LOST PET ID MARKED TO EXPIRE IN 15d LOST_ID='{$lostPet->id}'");
                    $this->info("LOST PET ID MARKED TO EXPIRE IN 15d LOST_ID={$lostPet->id}");
                } else {
                    logger()->info("NO CHANGES FOR LOST_ID='{$lostPet->id}'");
                    $this->info("NO CHANGES (EXPIRES AT) FOR LOST_ID={$lostPet->id}");
                }
            }
        });

        $this->info('Check and update completed.');
    }
}
