<?php

namespace App\Console\Commands;

use App\Mail\WelcomeEmail;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Console\Command;

class SendTestWelcomeEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-test-welcome-email {--email=test@misionmascota.test : Email address to send to} {--name=Usuario de Prueba : Name of the test user}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test welcome email to Mailpit';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->option('email');
        $name = $this->option('name');

        $this->info('Sending test welcome email...');
        $this->info("To: {$email}");
        $this->info("Name: {$name}");

        // Create a temporary user (not saved to database)
        $user = User::factory()->make([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => null,
        ]);

        // Set a temporary ID for URL generation
        $user->id = 999;

        // Send the email
        OutboundMail::send(new WelcomeEmail($user), $user->email);

        $this->newLine();
        $this->info('✓ Email sent successfully!');
        $this->info('View it at: http://localhost:8025');

        return Command::SUCCESS;
    }
}
