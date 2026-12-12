<?php

namespace App\Actions;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Support\Collection;

class LinkUserPetPosts
{
    /**
     * Link orphan pet posts to a user by matching the user's email with contact emails.
     *
     * @return Collection<int, LostPet|FoundPet>
     */
    public function execute(User $user): Collection
    {
        $linkedPosts = collect();

        $contacts = Contact::where('email', $user->email)
            ->whereNull('user_id')
            ->get();

        foreach ($contacts as $contact) {
            $lostPets = LostPet::where('contact_id', $contact->id)
                ->whereNull('user_id')
                ->get();

            foreach ($lostPets as $lostPet) {
                $lostPet->update(['user_id' => $user->id]);
                $linkedPosts->push($lostPet);
            }

            $foundPets = FoundPet::where('contact_id', $contact->id)
                ->whereNull('user_id')
                ->get();

            foreach ($foundPets as $foundPet) {
                $foundPet->update(['user_id' => $user->id]);
                $linkedPosts->push($foundPet);
            }

            $contact->update(['user_id' => $user->id]);
        }

        return $linkedPosts;
    }
}
