<?php

namespace Tests\Feature;

use App\Listeners\LinkUserPetPostsOnVerification;
use App\Mail\PostsLinkedToAccountEmail;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LinkUserPetPostsOnVerification::class)]
class LinkUserPetPostsOnVerificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_listener_is_registered_for_verified_event(): void
    {
        Event::fake();

        Event::assertListening(
            Verified::class,
            LinkUserPetPostsOnVerification::class
        );
    }

    public function test_links_posts_when_user_verifies_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'verified@example.com',
            'email_verified_at' => now(),
        ]);

        $contact = Contact::factory()->create([
            'email' => 'verified@example.com',
            'user_id' => null,
        ]);

        $lostPet = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'user_id' => null,
        ]);

        $listener = new LinkUserPetPostsOnVerification;
        $listener->handle(new Verified($user));

        $this->assertEquals($user->id, $lostPet->fresh()->user_id);
        $this->assertEquals($user->id, $contact->fresh()->user_id);

        Mail::assertSent(PostsLinkedToAccountEmail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->linkedPosts->count() === 1;
        });
    }

    public function test_does_not_send_email_when_no_posts_linked(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'noposts@example.com',
            'email_verified_at' => now(),
        ]);

        $listener = new LinkUserPetPostsOnVerification;
        $listener->handle(new Verified($user));

        Mail::assertNothingSent();
    }

    public function test_links_both_lost_and_found_pets_on_verification(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'bothpets@example.com',
            'email_verified_at' => now(),
        ]);

        $contact = Contact::factory()->create([
            'email' => 'bothpets@example.com',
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

        $listener = new LinkUserPetPostsOnVerification;
        $listener->handle(new Verified($user));

        $this->assertEquals($user->id, $lostPet->fresh()->user_id);
        $this->assertEquals($user->id, $foundPet->fresh()->user_id);

        Mail::assertSent(PostsLinkedToAccountEmail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->linkedPosts->count() === 2;
        });
    }
}
