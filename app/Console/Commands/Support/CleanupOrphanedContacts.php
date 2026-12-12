<?php

namespace App\Console\Commands\Support;

use App\Models\Contact;
use Illuminate\Console\Command;

class CleanupOrphanedContacts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cleanup:orphaned-contacts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Find and delete orphaned contacts (contacts without associated users, lost pets, or found pets)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Find all orphaned contacts (those without a user, lost pet, or found pet relationship)
        $orphanedContacts = Contact::doesntHave('user')
            ->doesntHave('lostPets')
            ->doesntHave('foundPets')
            ->get();

        if ($orphanedContacts->isEmpty()) {
            $this->info('No orphaned contacts found.');

            return 0;
        }

        // List the orphaned contacts and ask for deletion confirmation
        foreach ($orphanedContacts as $contact) {
            $this->info("Orphaned Contact Found: {$contact->fullname} (ID: {$contact->id})");

            // Ask for confirmation before deleting
            if ($this->confirm("Do you wish to delete this orphaned contact (ID: {$contact->id})?")) {
                $contact->delete();
                $this->info("Contact (ID: {$contact->id}) deleted.");
            } else {
                $this->info("Skipping deletion of contact (ID: {$contact->id}).");
            }
        }

        return 0;
    }
}
