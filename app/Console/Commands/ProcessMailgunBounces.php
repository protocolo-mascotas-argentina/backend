<?php

namespace App\Console\Commands;

use App\Models\Contact;
use App\Models\User;
use App\Services\Posts\DesistBouncedPosts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ProcessMailgunBounces extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-mailgun-bounces {--limit=100 : Number of bounces to fetch per request}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch bounces from Mailgun API, block hard-bounced emails and withdraw the expired posts left unreachable';

    public function __construct(private DesistBouncedPosts $desistBouncedPosts)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $domain = config('services.mailgun.domain');
        $secret = config('services.mailgun.secret');
        $endpoint = config('services.mailgun.endpoint', 'api.mailgun.net');

        if (! $domain || ! $secret) {
            $this->error('Mailgun is not configured. Set MAILGUN_DOMAIN and MAILGUN_SECRET in your .env file.');

            return self::FAILURE;
        }

        $this->info('Fetching bounces from Mailgun...');

        $limit = $this->option('limit');
        $url = "https://{$endpoint}/v3/{$domain}/bounces";

        try {
            $response = Http::withBasicAuth('api', $secret)
                ->get($url, [
                    'limit' => $limit,
                ]);

            if (! $response->successful()) {
                $reason = $response->json('message')
                    ?? ($response->json() === null ? Str::limit(trim($response->body()), 200) : '');

                $this->error('Failed to fetch bounces from Mailgun: '.$response->status().($reason !== '' ? " ({$reason})" : ''));

                if ($response->status() === 401) {
                    $this->line('Check MAILGUN_SECRET is a valid account API key (not a domain sending key or the SMTP password) and MAILGUN_ENDPOINT matches the domain region.');
                }

                return self::FAILURE;
            }

            $data = $response->json();
            $bounces = $data['items'] ?? [];

            if (empty($bounces)) {
                $this->info('No bounces found.');

                return self::SUCCESS;
            }

            $this->info('Found '.count($bounces).' bounce(s). Processing...');

            $hardBouncesProcessed = 0;
            $alreadyBlocked = 0;
            $postsDesisted = 0;

            foreach ($bounces as $bounce) {
                $email = $bounce['address'] ?? null;
                $code = (string) ($bounce['code'] ?? '');
                $error = (string) ($bounce['error'] ?? 'Unknown error');

                if (! $email) {
                    continue;
                }

                // Hard bounces typically have 5xx codes (permanent failures)
                // Code 550 = mailbox unavailable, 551 = user not local, 552 = exceeded storage, etc.
                $isHardBounce = $this->isHardBounce($code, $error);

                if ($isHardBounce) {
                    $this->line("Processing hard bounce for: {$email} (Code: {$code})");

                    $blocked = $this->blockEmail($email, $code);

                    if ($blocked) {
                        $hardBouncesProcessed++;
                    } else {
                        $alreadyBlocked++;
                    }

                    $postsDesisted += $this->desistExpiredPosts($email);
                }
            }

            $this->newLine();
            $this->info("✓ Processed {$hardBouncesProcessed} hard bounce(s).");

            if ($alreadyBlocked > 0) {
                $this->info("  {$alreadyBlocked} email(s) were already blocked.");
            }

            if ($postsDesisted > 0) {
                $this->info("  {$postsDesisted} expired post(s) were desisted.");
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Determine if a bounce is a hard bounce (permanent failure)
     */
    protected function isHardBounce(string $code, string $error): bool
    {
        // Hard bounces typically have 5xx SMTP codes
        if (str_starts_with($code, '5')) {
            return true;
        }

        // Also check for specific error keywords indicating permanent failures
        $hardBounceKeywords = [
            'does not exist',
            'user unknown',
            'mailbox unavailable',
            'recipient rejected',
            'address rejected',
            'domain not found',
            'no such user',
            'invalid recipient',
            'user not found',
        ];

        $errorLower = strtolower($error);

        foreach ($hardBounceKeywords as $keyword) {
            if (str_contains($errorLower, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Block an email address in users and contacts tables
     */
    protected function blockEmail(string $email, string $code): bool
    {
        $blocked = false;

        // Block in users table
        $usersUpdated = User::where('email', $email)
            ->whereNull('email_bounced_at')
            ->update([
                'email_bounced_at' => now(),
                'email_bounce_type' => $code,
            ]);

        if ($usersUpdated > 0) {
            $this->line("  → Blocked {$usersUpdated} user(s) with email: {$email}");
            $blocked = true;
        }

        // Block in contacts table
        $contactsUpdated = Contact::where('email', $email)
            ->whereNull('email_bounced_at')
            ->update([
                'email_bounced_at' => now(),
                'email_bounce_type' => $code,
            ]);

        if ($contactsUpdated > 0) {
            $this->line("  → Blocked {$contactsUpdated} contact(s) with email: {$email}");
            $blocked = true;
        }

        return $blocked;
    }

    /**
     * Withdraw the expired posts that this address left without any way in.
     */
    protected function desistExpiredPosts(string $email): int
    {
        $desisted = $this->desistBouncedPosts->handle($email);

        foreach ($desisted as $post) {
            $this->line('  → Desisted expired '.class_basename($post)." #{$post->getKey()}");
        }

        return $desisted->count();
    }
}
