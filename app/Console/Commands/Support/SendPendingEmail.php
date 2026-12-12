<?php

namespace App\Console\Commands\Support;

use App\Mail\PendingEmail;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Console\Command;

class SendPendingEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-pending-email {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');

        $user = User::where('email', $email)->firstOrFail();

        if ($user->formSubmissions()->count() > 0) {
            $this->warn('User already has form submissions. Skipping');

            return;
        }

        activity()
            ->performedOn($user)
            ->withProperties(['type' => 'info'])
            ->log('envió mail de seguimiento');

        logger()->info("Envio de mail de seguimiento UID='{$user->id}'");

        OutboundMail::send(new PendingEmail($user), $user->email);

        $this->info('Email queued');
    }
}
