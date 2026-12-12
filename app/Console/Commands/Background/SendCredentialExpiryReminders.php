<?php

namespace App\Console\Commands\Background;

use App\Mail\CredentialExpiryReminderEmail;
use App\Models\PetCredential;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\CredentialStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Warns a family before their IDM lapses, and once more the day after, so a
 * renewal is never a surprise. Each reminder is sent at most once per card.
 */
class SendCredentialExpiryReminders extends Command
{
    protected $signature = 'app:send-credential-expiry-reminders';

    protected $description = 'Email IDM owners before and just after their credential expires';

    public function handle(): int
    {
        $sent = 0;

        foreach ($this->reminderOffsets() as $daysLeft) {
            $sent += $this->remindFor($daysLeft);
        }

        $this->info("Recordatorios de IDM enviados: {$sent}.");

        return self::SUCCESS;
    }

    /**
     * Positive numbers are days before expiry; -1 is the day after it lapsed.
     *
     * @return array<int, int>
     */
    private function reminderOffsets(): array
    {
        $offsets = array_map('intval', (array) config('biz.credential.expiry_reminder_days', [30, 7]));
        $offsets[] = -1;

        return $offsets;
    }

    private function remindFor(int $daysLeft): int
    {
        $target = $daysLeft >= 0
            ? Carbon::today()->addDays($daysLeft)
            : Carbon::today()->subDays(abs($daysLeft));

        $credentials = PetCredential::query()
            ->with('contact')
            ->whereNotNull('expires_at')
            ->whereNot('status', CredentialStatus::Revoked->value)
            ->whereDate('expires_at', $target->toDateString())
            ->get()
            ->filter(fn (PetCredential $credential): bool => ! $this->alreadyReminded($credential, $daysLeft));

        foreach ($credentials as $credential) {
            $email = $credential->contact->email;

            if (empty($email)) {
                continue;
            }

            OutboundMail::send(new CredentialExpiryReminderEmail($credential, $daysLeft), $email);

            $this->markReminded($credential, $daysLeft);

            $this->line("Recordatorio {$daysLeft}d para {$credential->reference()} → {$email}");
        }

        return $credentials->count();
    }

    private function alreadyReminded(PetCredential $credential, int $daysLeft): bool
    {
        return in_array((string) $daysLeft, array_map('strval', (array) ($credential->reminders_sent ?? [])), true);
    }

    private function markReminded(PetCredential $credential, int $daysLeft): void
    {
        $sent = (array) ($credential->reminders_sent ?? []);
        $sent[] = (string) $daysLeft;

        $credential->forceFill(['reminders_sent' => array_values(array_unique($sent))])->save();
    }
}
