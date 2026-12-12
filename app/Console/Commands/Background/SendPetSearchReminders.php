<?php

namespace App\Console\Commands\Background;

use App\Jobs\SendPetSearchReminderJob;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Journey\BuildJourneyDigest;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SendPetSearchReminders extends Command
{
    protected $signature = 'app:send-pet-search-reminders {limit? : Maximum number of eligible posts to process}';

    protected $description = 'Send debounced reminder emails for active lost and found pet posts';

    public function __construct(private BuildJourneyDigest $journeyDigest)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Starting pet search reminder email process...');

        $eligiblePosts = $this->eligibleLostPets()->map(fn (LostPet $post): array => $this->formatEligiblePost($post, 'lost'))
            ->concat($this->eligibleFoundPets()->map(fn (FoundPet $post): array => $this->formatEligiblePost($post, 'found')))
            ->values();

        $limit = $this->resolveLimit();

        if ($limit !== null) {
            $eligiblePosts = $eligiblePosts->take($limit)->values();
        }

        $recipientCount = $this->dispatchGroupedReminders($eligiblePosts);

        $this->info("Queued {$recipientCount} grouped reminders covering {$eligiblePosts->count()} posts");

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, LostPet>
     */
    protected function eligibleLostPets(): Collection
    {
        return LostPet::query()
            ->with(['user', 'petable.lostPet', 'petable.foundPet', 'petable.seenPet', 'contact'])
            ->where('status', PostStatus::ACTIVE->value)
            ->silentSince(now()->subDays(30))
            ->where(function (Builder $query): void {
                $query
                    ->where(function (Builder $query): void {
                        $query->whereNull('search_reminder_sent_at')
                            ->where('created_at', '<=', now()->subDays(7));
                    })
                    ->orWhere('search_reminder_sent_at', '<=', now()->subDays(7));
            })
            ->where(function (Builder $query): void {
                $query
                    ->whereHas('user', fn (Builder $query): Builder => $query->whereNotNull('email'))
                    ->orWhereHas('contact', fn (Builder $query): Builder => $query->whereNotNull('email'));
            })
            ->get();
    }

    /**
     * @return Collection<int, FoundPet>
     */
    protected function eligibleFoundPets(): Collection
    {
        return FoundPet::query()
            ->with(['user', 'petable.lostPet', 'petable.foundPet', 'petable.seenPet', 'contact'])
            ->where('status', PostStatus::ACTIVE->value)
            ->silentSince(now()->subDays(30))
            ->where(function (Builder $query): void {
                $query
                    ->where(function (Builder $query): void {
                        $query->whereNull('search_reminder_sent_at')
                            ->where('created_at', '<=', now()->subDays(7));
                    })
                    ->orWhere('search_reminder_sent_at', '<=', now()->subDays(7));
            })
            ->where(function (Builder $query): void {
                $query
                    ->whereHas('user', fn (Builder $query): Builder => $query->whereNotNull('email'))
                    ->orWhereHas('contact', fn (Builder $query): Builder => $query->whereNotNull('email'));
            })
            ->get();
    }

    /**
     * @param  Collection<int, array{post: LostPet|FoundPet, type: string, recipient_email: string, contact_name: string}>  $eligiblePosts
     */
    protected function dispatchGroupedReminders(Collection $eligiblePosts): int
    {
        $groupedPosts = $eligiblePosts->groupBy('recipient_email');
        $sent = 0;

        foreach ($groupedPosts as $recipientEmail => $posts) {
            if (! $this->isWorthSending($posts)) {
                $this->line("Skipped reminder to {$recipientEmail}: nothing due and no expired post");

                continue;
            }

            $sent++;

            $postRefs = $posts->map(fn (array $item): array => [
                'type' => $item['type'],
                'id' => $item['post']->id,
            ])->values()->all();

            foreach ($posts as $item) {
                $item['post']->update(['search_reminder_sent_at' => now()]);
            }

            SendPetSearchReminderJob::dispatch(
                recipientEmail: $recipientEmail,
                contactName: $posts->first()['contact_name'],
                postRefs: $postRefs,
            );

            $this->line("Queued grouped pet search reminder to {$recipientEmail} covering {$posts->count()} posts");
        }

        return $sent;
    }

    /**
     * A reminder is only worth an envelope when it carries something: a journey
     * step the family owes, or a post that expired and needs renewing. Without
     * either, the old weekly "seguimos acompañando" note was just noise.
     *
     * @param  Collection<int, array{post: LostPet|FoundPet, type: string, recipient_email: string, contact_name: string}>  $posts
     */
    protected function isWorthSending(Collection $posts): bool
    {
        foreach ($posts as $item) {
            $post = $item['post'];

            if ($post->expires_at?->isPast() === true) {
                return true;
            }

            if ($this->journeyDigest->forPost($post) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{post: LostPet|FoundPet, type: string, recipient_email: string, contact_name: string}
     */
    protected function formatEligiblePost(LostPet|FoundPet $post, string $type): array
    {
        $recipientEmail = $post->user?->email ?: $post->contact?->email;

        return [
            'post' => $post,
            'type' => $type,
            'recipient_email' => $recipientEmail,
            'contact_name' => $this->resolveContactName($post->user, $post->contact),
        ];
    }

    protected function resolveContactName(?User $user, ?Contact $contact): string
    {
        return $user?->name ?: $contact?->firstname ?: 'Hola';
    }

    protected function resolveLimit(): ?int
    {
        $limit = $this->argument('limit');

        if ($limit === null) {
            return null;
        }

        $limit = (int) $limit;

        return $limit > 0 ? $limit : null;
    }
}
