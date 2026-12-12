<?php

namespace App\Console\Commands\Support;

use App\Models\User;
use Illuminate\Console\Command;

class FixMissingUsernamesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:fix-usernames';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign random unique usernames (usuario1, usuario2...) to users with empty or null username';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $users = User::whereNull('username')
            ->orWhere('username', '')
            ->get();

        if ($users->isEmpty()) {
            $this->info('✅ No hay usuarios con nombre de usuario vacío o nulo.');

            return Command::SUCCESS;
        }

        $this->info("Encontrados {$users->count()} usuarios sin nombre de usuario.");
        $counter = 1;

        foreach ($users as $user) {
            // Generate a base username like usuario1, usuario2, ...
            do {
                $username = 'usuario'.$counter++;
            } while (User::where('username', $username)->exists());

            $user->username = $username;
            $user->save();

            $this->line("→ Asignado: {$user->name} → {$username}");
        }

        $this->newLine();
        $this->info('🎉 Todos los usuarios ahora tienen un nombre de usuario único.');

        return Command::SUCCESS;
    }
}
