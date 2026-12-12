<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Events\NewCommentCreated;
use App\Listeners\EmailPostOwnerOfComment;
use App\Mail\NewCommentEmail;
use App\Models\Contact;
use App\Models\LostPet;
use App\Models\NotificationPreference;
use App\Models\Pet;
use App\Models\User;
use BeyondCode\Comments\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(EmailPostOwnerOfComment::class)]
#[CoversClass(NewCommentEmail::class)]
class CommentOwnerEmailTest extends TestCase
{
    use RefreshDatabase;

    private function lostCase(?User $owner = null, ?string $contactEmail = null): array
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);

        LostPet::factory()->create([
            'user_id' => $owner?->id,
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'contact_id' => Contact::factory()->create(['email' => $contactEmail])->id,
        ]);

        return [$pet->fresh(), $owner];
    }

    private function comment(Pet $pet, User $commenter, string $body = 'Creo que la vi en la plaza'): Comment
    {
        return $pet->commentAsUser($commenter, $body);
    }

    private function dispatchTo(Pet $pet, Comment $comment): void
    {
        app(EmailPostOwnerOfComment::class)->handle(new NewCommentCreated($comment, $pet));
    }

    public function test_it_emails_the_registered_owner(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['email' => 'duenio@example.com']);
        [$pet] = $this->lostCase($owner);

        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create(['name' => 'Ana'])));

        Mail::assertSent(NewCommentEmail::class, function (NewCommentEmail $mail): bool {
            return $mail->hasTo('duenio@example.com')
                && str_contains($mail->comment->comment, 'la vi en la plaza');
        });
    }

    public function test_the_email_renders_the_comment_and_a_link_to_the_post(): void
    {
        $owner = User::factory()->create();
        [$pet] = $this->lostCase($owner);
        $comment = $this->comment($pet, User::factory()->create(['name' => 'Ana Vecina']));

        $rendered = (new NewCommentEmail($comment, $pet, 'Ana'))->render();

        $this->assertStringContainsString('Ana Vecina', $rendered);
        $this->assertStringContainsString('la vi en la plaza', $rendered);
        $this->assertStringContainsString(route('pet.profile', $pet).'#comentarios', $rendered);
    }

    public function test_it_emails_the_contact_of_a_guest_post(): void
    {
        Mail::fake();

        [$pet] = $this->lostCase(null, 'familia@example.com');

        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create()));

        Mail::assertSent(NewCommentEmail::class, fn (NewCommentEmail $mail): bool => $mail->hasTo('familia@example.com'));
    }

    public function test_it_does_not_email_a_post_without_any_recipient(): void
    {
        Mail::fake();

        [$pet] = $this->lostCase();

        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create()));

        Mail::assertNothingSent();
    }

    public function test_an_owner_commenting_on_their_own_post_gets_no_email(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        [$pet] = $this->lostCase($owner);

        $this->dispatchTo($pet, $this->comment($pet, $owner, 'Sigo buscando'));

        Mail::assertNothingSent();
    }

    public function test_a_muted_type_keeps_the_bell_but_skips_the_email(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        [$pet] = $this->lostCase($owner);

        NotificationPreference::create([
            'user_id' => $owner->id,
            'type' => NotificationType::PostComment->value,
            'enabled' => true,
            'muted' => true,
        ]);

        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create()));

        Mail::assertNothingSent();
    }

    public function test_a_disabled_type_skips_the_email(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        [$pet] = $this->lostCase($owner);

        NotificationPreference::create([
            'user_id' => $owner->id,
            'type' => NotificationType::PostComment->value,
            'enabled' => false,
            'muted' => false,
        ]);

        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create()));

        Mail::assertNothingSent();
    }

    public function test_a_second_comment_inside_the_window_does_not_email_again(): void
    {
        Mail::fake();
        config(['comments.owner_email_throttle_hours' => 6]);

        $owner = User::factory()->create();
        [$pet] = $this->lostCase($owner);

        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create(), 'Primer comentario'));
        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create(), 'Segundo comentario'));

        Mail::assertSentCount(1);
    }

    public function test_the_throttle_can_be_switched_off(): void
    {
        Mail::fake();
        config(['comments.owner_email_throttle_hours' => 0]);

        $owner = User::factory()->create();
        [$pet] = $this->lostCase($owner);

        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create(), 'Primer comentario'));
        $this->dispatchTo($pet, $this->comment($pet, User::factory()->create(), 'Segundo comentario'));

        Mail::assertSentCount(2);
    }
}
