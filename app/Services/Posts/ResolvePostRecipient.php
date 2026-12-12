<?php

namespace App\Services\Posts;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;

/**
 * Who to write to about a case: the account behind the post if there is one,
 * and the contact loaded on the form otherwise.
 *
 * @phpstan-type Recipient array{email: string, name: string, user_id: int|null}
 */
class ResolvePostRecipient
{
    /**
     * @return Recipient|null
     */
    public function handle(LostPet|FoundPet|SeenPet|null $post): ?array
    {
        if ($post === null) {
            return null;
        }

        $account = $post->user()->first();

        if ($account !== null && $account->getAttribute('email')) {
            return [
                'email' => (string) $account->getAttribute('email'),
                'name' => (string) $account->getAttribute('name'),
                'user_id' => (int) $account->getKey(),
            ];
        }

        $contact = $post->contact()->first();

        if ($contact !== null && $contact->getAttribute('email')) {
            return [
                'email' => (string) $contact->getAttribute('email'),
                'name' => trim($contact->getAttribute('firstname').' '.$contact->getAttribute('lastname')),
                'user_id' => null,
            ];
        }

        return null;
    }
}
