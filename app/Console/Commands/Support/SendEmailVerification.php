<?php

namespace App\Console\Commands\Support;

use App\Models\User;
use Illuminate\Console\Command;

class SendEmailVerification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-email-verification
                            {emails?* : Email addresses of the accounts to verify}
                            {--file= : Path to a file with one email per line (or comma separated)}
                            {--dry-run : List what would be sent without sending}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send the email verification link to a list of accounts';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $emails = $this->requestedEmails();

        if ($emails === null) {
            return self::FAILURE;
        }

        if ($emails === []) {
            $this->error('Pasá al menos un email como argumento o con --file.');

            return self::FAILURE;
        }

        $users = User::query()->whereIn('email', $emails)->get()
            ->keyBy(fn (User $user): string => mb_strtolower($user->email));

        $rows = [];
        $sent = 0;

        foreach ($emails as $email) {
            $user = $users->get($email);

            if ($user === null) {
                $rows[] = [$email, 'no existe'];

                continue;
            }

            if ($user->hasVerifiedEmail()) {
                $rows[] = [$email, 'ya verificado'];

                continue;
            }

            if (! $this->option('dry-run')) {
                $user->sendEmailVerificationNotification();

                activity()
                    ->performedOn($user)
                    ->withProperties(['type' => 'info'])
                    ->log('reenvió el email de verificación');
            }

            $rows[] = [$email, $this->option('dry-run') ? 'se enviaría' : 'enviado'];
            $sent++;
        }

        $this->table(['Email', 'Resultado'], $rows);
        $this->info(($this->option('dry-run') ? 'Se enviarían' : 'Enviados').": {$sent} de ".count($emails));

        return self::SUCCESS;
    }

    /**
     * Arguments and the --file contents, trimmed, lowercased and de-duplicated.
     * Null when the file cannot be read.
     *
     * @return array<int, string>|null
     */
    private function requestedEmails(): ?array
    {
        $raw = collect((array) $this->argument('emails'));

        if ($file = $this->option('file')) {
            if (! is_readable($file)) {
                $this->error("No se puede leer el archivo: {$file}");

                return null;
            }

            $raw = $raw->merge(preg_split('/[\s,;]+/', (string) file_get_contents($file)));
        }

        return $raw
            ->map(fn ($email): string => mb_strtolower(trim((string) $email)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
