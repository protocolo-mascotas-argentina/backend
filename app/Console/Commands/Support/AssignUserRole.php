<?php

namespace App\Console\Commands\Support;

use App\Models\User;
use Illuminate\Console\Command;

class AssignUserRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:assign-user-role {email} {roleName}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign role name to user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        $roleName = $this->argument('roleName');

        $user = User::whereEmail($email)->firstOrFail();

        $user->assignRole($roleName);

        $this->info("User {$user->id} was assigned role {$roleName}");

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->withProperties([
                'type' => 'info',
                'target_user' => $user->id,
                'role_name' => $roleName,
            ])
            ->log('asignó un rol de usuario');

        $this->info('Done.');
    }
}
