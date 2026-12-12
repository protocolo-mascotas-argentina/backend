<?php

namespace Tests\Feature;

use App\Actions\LinkUserPetPosts;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LinkUserPetPosts::class)]
class LinkUserPetPostsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_links_lost_pet_to_user_by_matching_contact_email(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $contact = Contact::factory()->create([
            'email' => 'owner@example.com',
            'user_id' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($user);

        $this->assertCount(1, $linkedPosts);
        $this->assertEquals($lostPet->id, $linkedPosts->first()->id);
        $this->assertEquals($user->id, $lostPet->fresh()->user_id);
        $this->assertEquals($user->id, $contact->fresh()->user_id);
    }

    public function test_links_found_pet_to_user_by_matching_contact_email(): void
    {
        $user = User::factory()->create(['email' => 'finder@example.com']);

        $contact = Contact::factory()->create([
            'email' => 'finder@example.com',
            'user_id' => null,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($user);

        $this->assertCount(1, $linkedPosts);
        $this->assertEquals($foundPet->id, $linkedPosts->first()->id);
        $this->assertEquals($user->id, $foundPet->fresh()->user_id);
        $this->assertEquals($user->id, $contact->fresh()->user_id);
    }

    public function test_links_multiple_posts_from_same_contact(): void
    {
        $user = User::factory()->create(['email' => 'multi@example.com']);

        $contact = Contact::factory()->create([
            'email' => 'multi@example.com',
            'user_id' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($user);

        $this->assertCount(2, $linkedPosts);
        $this->assertEquals($user->id, $lostPet->fresh()->user_id);
        $this->assertEquals($user->id, $foundPet->fresh()->user_id);
        $this->assertEquals($user->id, $contact->fresh()->user_id);
    }

    public function test_does_not_link_posts_with_different_contact_email(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $contact = Contact::factory()->create([
            'email' => 'different@example.com',
            'user_id' => null,
        ]);

        LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($user);

        $this->assertCount(0, $linkedPosts);
        $this->assertNull($contact->fresh()->user_id);
    }

    public function test_does_not_link_posts_already_linked_to_another_user(): void
    {
        $existingUser = User::factory()->create();
        $newUser = User::factory()->create(['email' => 'new@example.com']);

        $contact = Contact::factory()->create([
            'email' => 'new@example.com',
            'user_id' => null,
        ]);

        LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => $existingUser->id,
        ]);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($newUser);

        $this->assertCount(0, $linkedPosts);
    }

    public function test_does_not_link_contacts_already_linked_to_another_user(): void
    {
        $existingUser = User::factory()->create();
        $newUser = User::factory()->create(['email' => 'new@example.com']);

        $contact = Contact::factory()->create([
            'email' => 'new@example.com',
            'user_id' => $existingUser->id,
        ]);

        LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($newUser);

        $this->assertCount(0, $linkedPosts);
        $this->assertEquals($existingUser->id, $contact->fresh()->user_id);
    }

    public function test_returns_empty_collection_when_no_matching_contacts(): void
    {
        $user = User::factory()->create(['email' => 'nobody@example.com']);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($user);

        $this->assertCount(0, $linkedPosts);
    }

    public function test_links_posts_from_multiple_contacts_with_same_email(): void
    {
        $user = User::factory()->create(['email' => 'shared@example.com']);

        $contact1 = Contact::factory()->create([
            'email' => 'shared@example.com',
            'user_id' => null,
        ]);

        $contact2 = Contact::factory()->create([
            'email' => 'shared@example.com',
            'user_id' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact1->id,
            'user_id' => null,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => $contact2->id,
            'user_id' => null,
        ]);

        $action = new LinkUserPetPosts;
        $linkedPosts = $action->execute($user);

        $this->assertCount(2, $linkedPosts);
        $this->assertEquals($user->id, $lostPet->fresh()->user_id);
        $this->assertEquals($user->id, $foundPet->fresh()->user_id);
        $this->assertEquals($user->id, $contact1->fresh()->user_id);
        $this->assertEquals($user->id, $contact2->fresh()->user_id);
    }
}
