<?php

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;

class GatheringSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 20 gatherings with members
        \App\Models\Gathering::factory(20)->create()->each(function ($gathering) {
            // Add creator as admin
            $gathering->users()->attach($gathering->created_by, ['role' => 'admin']);

            // Add 1-2 additional admins (random users)
            $additionalAdmins = rand(0, 2);
            if ($additionalAdmins > 0) {
                $adminUsers = \App\Models\User::inRandomOrder()->limit($additionalAdmins)->get();
                foreach ($adminUsers as $admin) {
                    if (! $gathering->users()->where('user_id', $admin->id)->exists()) {
                        $gathering->users()->attach($admin->id, ['role' => 'admin']);
                    }
                }
            }

            // Add 2-6 regular members
            $memberCount = rand(2, 6);
            $memberUsers = \App\Models\User::inRandomOrder()->limit($memberCount)->get();
            foreach ($memberUsers as $member) {
                if (! $gathering->users()->where('user_id', $member->id)->exists()) {
                    $gathering->users()->attach($member->id, ['role' => 'member']);
                }
            }
        });
    }
}
