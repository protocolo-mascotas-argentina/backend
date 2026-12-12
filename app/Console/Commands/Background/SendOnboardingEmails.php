<?php

namespace App\Console\Commands\Background;

use App\Mail\FoundPetOnboardingEmail;
use App\Mail\LostPetOnboardingEmail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\Source;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;

class SendOnboardingEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-onboarding-emails
        {type=all : Which posts to email: lost, found or all}
        {--count=10 : Number of most recent posts per type to email}
        {--email= : Only email posts belonging to this address (manual single-recipient run)}
        {--force : Resend even to posts that were already onboarded}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send the onboarding email to the most recent lost/found posts that have a linked user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = strtolower((string) $this->argument('type'));

        if (! in_array($type, ['lost', 'found', 'all'], true)) {
            $this->error("Invalid type '{$type}'. Use lost, found or all.");

            return self::INVALID;
        }

        $email = $this->targetEmail();

        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Invalid email '{$email}'.");

            return self::INVALID;
        }

        $count = max(1, (int) $this->option('count'));
        $total = 0;

        if ($type === 'lost' || $type === 'all') {
            $total += $this->sendForLostPets($count);
        }

        if ($type === 'found' || $type === 'all') {
            $total += $this->sendForFoundPets($count);
        }

        if ($total === 0 && $email !== null) {
            $this->warn("No pending {$type} post found for {$email}. Use --force to resend an already onboarded post.");
        }

        $this->info("Queued {$total} onboarding email(s).");

        return self::SUCCESS;
    }

    /**
     * The single address this run is restricted to, if any.
     */
    protected function targetEmail(): ?string
    {
        $email = trim((string) $this->option('email'));

        return $email === '' ? null : $email;
    }

    protected function sendForLostPets(int $count): int
    {
        /** @var Collection<int, LostPet> $posts */
        $posts = $this->baseQuery(LostPet::query(), $count)->get();

        return $this->dispatchEach($posts, fn (LostPet $post, string $name, string $url): Mailable => new LostPetOnboardingEmail($post, $name, $url), 'lost');
    }

    protected function sendForFoundPets(int $count): int
    {
        /** @var Collection<int, FoundPet> $posts */
        $posts = $this->baseQuery(FoundPet::query(), $count)->get();

        return $this->dispatchEach($posts, fn (FoundPet $post, string $name, string $url): Mailable => new FoundPetOnboardingEmail($post, $name, $url), 'found');
    }

    /**
     * The most recent posts that have a linked user with an email address.
     *
     * @param  Builder<LostPet>|Builder<FoundPet>  $query
     * @return Builder<LostPet>|Builder<FoundPet>
     */
    protected function baseQuery(Builder $query, int $count): Builder
    {
        return $query
            ->with(['user', 'contact'])
            ->whereNotNull('user_id')
            ->where('source', '!=', Source::Instagram->value)
            ->whereHas('user', function (Builder $q): void {
                $q->whereNotNull('email')
                    ->when($this->targetEmail(), fn (Builder $userQuery, string $email) => $userQuery->where('email', $email));
            })
            ->when(! $this->option('force'), function (Builder $q): void {
                $q->whereNull('onboarding_sent_at');
            })
            ->latest()
            ->limit($count);
    }

    /**
     * @param  Collection<int, LostPet>|Collection<int, FoundPet>  $posts
     * @param  callable(LostPet|FoundPet, string, string): Mailable  $makeMailable
     */
    protected function dispatchEach(Collection $posts, callable $makeMailable, string $label): int
    {
        $sent = 0;

        foreach ($posts as $post) {
            $recipient = $post->user?->email ?? $post->contact?->email;

            if (! $recipient) {
                $this->warn("Skipping {$label} post #{$post->id}: no recipient email.");

                continue;
            }

            $contactName = $post->user?->name ?? $post->contact?->firstname ?? 'Hola';

            OutboundMail::send($makeMailable($post, $contactName, route('pet.profile', $post->petable_id)), $recipient);

            $post->forceFill(['onboarding_sent_at' => now()])->saveQuietly();

            $this->line("Queued {$label} onboarding for post #{$post->id} to {$recipient}");

            $sent++;
        }

        return $sent;
    }
}
