<?php

namespace App\Console\Commands\Support;

use App\Actions\LinkUserPetPosts;
use App\Mail\PostsLinkedToAccountEmail;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class LinkUserPosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:link-user-posts {--dry-run : Preview what would be linked without actually linking}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Links orphan pet posts to users by matching contact email';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No records will be updated');
            $this->newLine();
        }

        $this->info('Finding verified users without linked posts...');

        $users = User::query()
            ->whereNotNull('email_verified_at')
            ->doesntHave('lostPets')
            ->doesntHave('foundPets')
            ->get();

        if ($users->isEmpty()) {
            $this->info('No eligible users found.');

            return self::SUCCESS;
        }

        $this->info("Found {$users->count()} user(s) to check. Processing...");
        $this->newLine();

        $action = new LinkUserPetPosts;
        $totalLinked = 0;
        $usersLinked = 0;

        foreach ($users as $user) {
            if (! $user->hasVerifiedEmail()) {
                $this->warn("  Skipping user {$user->email} (ID: {$user->id}) - email not verified");

                continue;
            }

            if ($dryRun) {
                $linkedPosts = $this->previewLinks($user);
            } else {
                $linkedPosts = $action->execute($user);
            }

            if ($linkedPosts->isNotEmpty()) {
                $usersLinked++;
                $totalLinked += $linkedPosts->count();

                foreach ($linkedPosts as $post) {
                    $type = $post instanceof LostPet ? 'Perdida' : 'Encontrada';
                    $this->line("  → Linked: {$post->pet_name} ({$type}) to {$user->email}");
                }

                if (! $dryRun) {
                    try {
                        OutboundMail::send(new PostsLinkedToAccountEmail($user, $linkedPosts));
                    } catch (\Exception $e) {
                        $this->error("  → Failed to queue notification email to {$user->email}: {$e->getMessage()}");
                    }
                }
            }
        }

        $this->newLine();

        if ($dryRun) {
            $this->info("Dry run completed. Would have linked {$totalLinked} post(s) for {$usersLinked} user(s).");
        } else {
            $this->info("Linked {$totalLinked} post(s) for {$usersLinked} user(s).");
        }

        return self::SUCCESS;
    }

    /**
     * Preview what posts would be linked without making changes.
     */
    private function previewLinks(User $user): Collection
    {
        $posts = collect();

        $contacts = Contact::where('email', $user->email)
            ->whereNull('user_id')
            ->get();

        foreach ($contacts as $contact) {
            $lostPets = LostPet::where('contact_id', $contact->id)
                ->whereNull('user_id')
                ->get();

            $foundPets = FoundPet::where('contact_id', $contact->id)
                ->whereNull('user_id')
                ->get();

            $posts = $posts->merge($lostPets)->merge($foundPets);
        }

        return $posts;
    }
}
