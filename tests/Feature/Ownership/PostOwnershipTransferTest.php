<?php

namespace Tests\Feature\Ownership;

use App\Enums\PetPostAbility;
use App\Mail\PostOwnershipChanged;
use App\Mail\PostOwnershipOffered;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetPostMember;
use App\Models\PostOwnershipOffer;
use App\Models\SeenPet;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\Ownership\PostOwnershipTerms;
use App\Services\Ownership\PostOwnershipTransfer;
use App\Settings\FamilySettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(PostOwnershipTransfer::class)]
#[CoversClass(PostOwnershipOffer::class)]
class PostOwnershipTransferTest extends TestCase
{
    use BuildsInboxThreads;
    use DatabaseTransactions;

    private PostOwnershipTransfer $transfer;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Mail::fake();
        $this->transfer = app(PostOwnershipTransfer::class);
        $this->staff = User::factory()->create(['name' => 'Moderadora Ana']);
    }

    public function test_the_recipient_is_found_by_exact_email_or_by_id(): void
    {
        $user = User::factory()->create(['email' => 'familia@example.com']);

        $this->assertTrue($this->transfer->findRecipient(' familia@example.com ')->is($user));
        $this->assertTrue($this->transfer->findRecipient((string) $user->id)->is($user));
        $this->assertNull($this->transfer->findRecipient('familia@example'));
        $this->assertNull($this->transfer->findRecipient(''));
    }

    public function test_the_recipient_must_be_a_finished_unbanned_account_other_than_the_holder(): void
    {
        $owner = User::factory()->create();
        $post = $this->foundPost($owner);

        $this->assertNotNull($this->transfer->recipientBlocker($post, null));
        $this->assertSame('Esa cuenta ya está a cargo de este aviso.', $this->transfer->recipientBlocker($post, $owner));
        $this->assertSame('Esa cuenta está bloqueada.', $this->transfer->recipientBlocker($post, User::factory()->create(['banned_at' => now()])));
        $this->assertSame('Esa cuenta todavía no terminó de registrarse.', $this->transfer->recipientBlocker($post, User::factory()->pendingSignup()->create()));
        $this->assertNull($this->transfer->recipientBlocker($post, User::factory()->create()));
    }

    public function test_a_recipient_who_already_holds_a_lost_post_needs_the_limit_ignored(): void
    {
        $recipient = User::factory()->create();
        $this->lostPost($recipient, []);
        $post = $this->lostPost(User::factory()->create());

        $this->assertStringContainsString('ignorar el límite', $this->transfer->recipientBlocker($post, $recipient));
        $this->assertNull($this->transfer->recipientBlocker($post, $recipient, ignoreLostPostLimit: true));
    }

    public function test_an_offer_waits_for_the_recipient_and_tells_them_by_bell_and_email(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->create();
        $post = $this->lostPost($owner);

        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));

        $this->assertTrue($offer->isPending());
        $this->assertSame($owner->id, $offer->from_user_id);
        $this->assertTrue($offer->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()));
        $this->assertSame($owner->id, $post->fresh()->user_id);
        $this->assertTrue($this->transfer->pendingOfferTo($recipient, $post)->is($offer));
        $this->assertNull($this->transfer->pendingOfferTo($owner, $post));
        Notification::assertSentTo($recipient, InAppNotification::class);
        Mail::assertQueued(PostOwnershipOffered::class, fn (PostOwnershipOffered $mail): bool => $mail->hasTo($recipient->email));
    }

    public function test_a_new_offer_withdraws_the_pending_one(): void
    {
        $post = $this->lostPost(User::factory()->create());

        $first = $this->transfer->offer($this->staff, $post, User::factory()->create(), new PostOwnershipTerms('Primera oferta.'));
        $second = $this->transfer->offer($this->staff, $post, User::factory()->create(), new PostOwnershipTerms('Segunda oferta.'));

        $this->assertNotNull($first->fresh()->cancelled_at);
        $this->assertTrue($this->transfer->pendingFor($post)->is($second));
    }

    public function test_an_offer_past_seven_days_is_gone(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost(User::factory()->create());
        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));

        $this->travel(8)->days();

        $this->assertNull($this->transfer->pendingFor($post));
        $this->assertSame(PostOwnershipTransfer::INVALID_OFFER, $this->transfer->acceptBlocker($offer->fresh(), $recipient));
        $this->assertSame('Vencido', $offer->fresh()->statusLabel());
    }

    public function test_accepting_hands_the_post_over_and_keeps_the_former_holder_in_the_family(): void
    {
        [$conversation, $owner] = $this->postThread();
        $post = LostPet::query()->findOrFail($conversation->subject_id);
        $recipient = User::factory()->create();
        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));

        $this->assertNull($this->transfer->acceptBlocker($offer, $recipient));
        $this->transfer->accept($offer, $recipient);

        $post->refresh();
        $this->assertTrue($recipient->can(PetPostAbility::Own, $post));
        $this->assertTrue($owner->can(PetPostAbility::Manage, $post));
        $this->assertNotNull(PetPostMember::query()->where('user_id', $owner->id)->sole()->was_holder_at);
        $this->assertNotNull($offer->fresh()->accepted_at);
        $this->assertTrue($conversation->participants()->where('user_id', $recipient->id)->exists());
        $this->assertTrue($conversation->participants()->where('user_id', $owner->id)->exists());
        Mail::assertQueued(PostOwnershipChanged::class, fn (PostOwnershipChanged $mail): bool => $mail->hasTo($owner->email) && ! $mail->forNewHolder);
        Notification::assertSentTo($owner, InAppNotification::class);
    }

    public function test_the_former_holder_can_be_taken_out_of_the_post_entirely(): void
    {
        [$conversation, $owner] = $this->postThread();
        $post = LostPet::query()->findOrFail($conversation->subject_id);
        $recipient = User::factory()->create();

        $this->transfer->transferNow($this->staff, $post, $recipient, new PostOwnershipTerms('Cuenta nueva de la misma persona.', keepPreviousHolder: false));

        $post->refresh();
        $this->assertTrue($recipient->can(PetPostAbility::Own, $post));
        $this->assertFalse($owner->can(PetPostAbility::Manage, $post));
        $this->assertFalse(PetPostMember::query()->where('user_id', $owner->id)->exists());
        $this->assertFalse($conversation->participants()->where('user_id', $owner->id)->exists());
    }

    public function test_transferring_now_tells_both_sides(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->create();
        $post = $this->lostPost($owner);

        $offer = $this->transfer->transferNow($this->staff, $post, $recipient, new PostOwnershipTerms('Cuenta nueva de la misma persona.'));

        $this->assertNotNull($offer->accepted_at);
        $this->assertSame($recipient->id, $post->fresh()->user_id);
        Mail::assertQueued(PostOwnershipChanged::class, fn (PostOwnershipChanged $mail): bool => $mail->hasTo($recipient->email) && $mail->forNewHolder);
        Mail::assertQueued(PostOwnershipChanged::class, fn (PostOwnershipChanged $mail): bool => $mail->hasTo($owner->email) && ! $mail->forNewHolder);
        Mail::assertNotQueued(PostOwnershipOffered::class);
    }

    public function test_a_co_manager_who_receives_the_post_stops_being_a_member_and_family_offers_are_dropped(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $member = User::factory()->create();
        $other = User::factory()->create();
        $this->member($post, $member);
        $this->member($post, $other, ['transfer_offered_at' => now()]);

        $this->transfer->transferNow($this->staff, $post, $member, new PostOwnershipTerms('La familia lo pidió.'));

        $this->assertFalse(PetPostMember::query()->where('user_id', $member->id)->exists());
        $this->assertNull(PetPostMember::query()->where('user_id', $other->id)->sole()->transfer_offered_at);
        Notification::assertSentTo($other, InAppNotification::class);
    }

    public function test_the_former_holder_stays_even_when_the_family_is_full(): void
    {
        app(FamilySettings::class)->fill(['maxCoManagers' => 2])->save();
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        foreach (range(1, 2) as $ignored) {
            $this->member($post, User::factory()->create());
        }

        $this->transfer->transferNow($this->staff, $post, User::factory()->create(), new PostOwnershipTerms('La familia lo pidió.'));

        $this->assertTrue($owner->can(PetPostAbility::Manage, $post->fresh()));
    }

    public function test_the_post_keeps_its_contact_unless_the_team_asks_for_the_recipients(): void
    {
        $post = $this->lostPost(User::factory()->create());
        $contactId = $post->contact_id;

        $this->transfer->transferNow($this->staff, $post, User::factory()->create(), new PostOwnershipTerms('La familia lo pidió.'));
        $this->assertSame($contactId, $post->fresh()->contact_id);

        $recipient = User::factory()->create(['name' => 'Laura Díaz', 'email' => 'laura@example.com', 'phone' => '1155554444']);
        $this->transfer->transferNow($this->staff, $post->fresh(), $recipient, new PostOwnershipTerms('Ahora la lleva Laura.', useRecipientContact: true));

        $contact = $post->fresh()->contact;
        $this->assertNotSame($contactId, $contact->id);
        $this->assertSame('Laura Díaz', $contact->firstname);
        $this->assertSame('laura@example.com', $contact->email);
        $this->assertSame('1155554444', $contact->mobile);
        $this->assertTrue(Contact::query()->whereKey($contactId)->exists());
    }

    public function test_credentials_of_the_pet_follow_the_post(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $credential = PetCredential::factory()->create(['petable_type' => Pet::class, 'petable_id' => $post->petable_id, 'user_id' => $owner->id]);
        $otherCredential = PetCredential::factory()->create(['user_id' => $owner->id]);
        $recipient = User::factory()->create();

        $this->transfer->transferNow($this->staff, $post, $recipient, new PostOwnershipTerms('La familia lo pidió.'));

        $this->assertSame($recipient->id, $credential->fresh()->user_id);
        $this->assertSame($owner->id, $otherCredential->fresh()->user_id);
    }

    public function test_a_sighting_changes_hands_without_a_family(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->create();
        $pet = Pet::factory()->create();
        $post = SeenPet::factory()->create(['petable_id' => $pet->id, 'petable_type' => Pet::class, 'user_id' => $owner->id])->refresh();

        $this->transfer->transferNow($this->staff, $post, $recipient, new PostOwnershipTerms('Lo cargó otra persona.'));

        $this->assertTrue($recipient->can(PetPostAbility::Own, $post->fresh()));
        $this->assertFalse($owner->can(PetPostAbility::Manage, $post->fresh()));
        $this->assertFalse(PetPostMember::query()->exists());
    }

    public function test_a_post_nobody_held_can_be_handed_over(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost();

        $offer = $this->transfer->transferNow($this->staff, $post, $recipient, new PostOwnershipTerms('Aviso importado.'));

        $this->assertNull($offer->from_user_id);
        $this->assertSame($recipient->id, $post->fresh()->user_id);
        $this->assertFalse(PetPostMember::query()->exists());
        Mail::assertQueued(PostOwnershipChanged::class, 1);
    }

    public function test_a_closed_post_can_be_handed_over(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost(User::factory()->create(), ['status' => PostStatus::REUNITED->value]);

        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('Corregimos quién lo publicó.'));

        $this->assertNull($this->transfer->acceptBlocker($offer, $recipient));
    }

    public function test_the_recipient_is_checked_again_when_accepting(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost(User::factory()->create());
        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));

        $this->lostPost($recipient, []);
        $this->assertStringContainsString('ignorar el límite', $this->transfer->acceptBlocker($offer, $recipient));

        $recipient->update(['banned_at' => now()]);
        $this->assertSame('Esa cuenta está bloqueada.', $this->transfer->acceptBlocker($offer, $recipient->fresh()));

        $this->assertSame(PostOwnershipTransfer::INVALID_OFFER, $this->transfer->acceptBlocker($offer, User::factory()->create()));
    }

    public function test_an_ignored_limit_still_applies_when_accepting(): void
    {
        $recipient = User::factory()->create();
        $this->lostPost($recipient, []);
        $post = $this->lostPost(User::factory()->create());

        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('Caso especial.', ignoreLostPostLimit: true));

        $this->assertNull($this->transfer->acceptBlocker($offer, $recipient));
    }

    public function test_an_offer_cannot_be_accepted_twice(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost(User::factory()->create());
        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));
        $this->transfer->accept($offer, $recipient);

        $this->expectException(HttpException::class);

        $this->transfer->accept($offer->fresh(), $recipient);
    }

    public function test_declining_and_cancelling_leave_the_post_as_it_was(): void
    {
        $owner = User::factory()->create();
        $recipient = User::factory()->create();
        $post = $this->lostPost($owner);

        $declined = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('Primera oferta.'));
        $this->transfer->decline($declined, $recipient);

        $cancelled = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('Segunda oferta.'));
        $this->transfer->cancel($this->staff, $cancelled);

        $this->assertSame('Rechazado', $declined->fresh()->statusLabel());
        $this->assertSame('Cancelado', $cancelled->fresh()->statusLabel());
        $this->assertSame($this->staff->id, $cancelled->fresh()->cancelled_by_user_id);
        $this->assertSame($owner->id, $post->fresh()->user_id);
        $this->assertCount(2, $this->transfer->history($post));
        Notification::assertSentTo($this->staff, InAppNotification::class);
    }

    public function test_the_handover_is_written_to_the_activity_log_with_the_reason(): void
    {
        $owner = User::factory()->create(['name' => 'Voluntaria Sol']);
        $recipient = User::factory()->create(['name' => 'Familia Pérez']);
        $post = $this->lostPost($owner);

        $this->transfer->transferNow($this->staff, $post, $recipient, new PostOwnershipTerms('Lo publicó la voluntaria.'));

        $this->assertDatabaseHas('activity_log', [
            'causer_id' => $this->staff->id,
            'subject_id' => $post->petable_id,
            'description' => "el aviso pasó de Voluntaria Sol (#{$owner->id}) a Familia Pérez (#{$recipient->id}): Lo publicó la voluntaria.",
        ]);
    }

    public function test_the_emails_name_the_pet_and_never_carry_contact_details(): void
    {
        $owner = User::factory()->create(['name' => 'Voluntaria Sol']);
        $recipient = User::factory()->create(['name' => 'Familia Pérez', 'phone' => '1155554444']);
        $post = $this->lostPost($owner);

        $offer = $this->transfer->offer($this->staff, $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));
        $offered = (new PostOwnershipOffered($offer))->render();
        $this->assertStringContainsString('Toby', $offered);
        $this->assertStringContainsString('#traspaso', $offered);

        $this->transfer->accept($offer, $recipient);
        $changed = (new PostOwnershipChanged($offer->fresh(), forNewHolder: false))->render();
        $this->assertStringContainsString('Familia Pérez', $changed);
        $this->assertStringContainsString('Seguís en la familia del aviso', $changed);
        $this->assertStringNotContainsString('1155554444', $changed);
        $this->assertStringNotContainsString($recipient->email, $changed);
    }

    private function foundPost(User $owner): FoundPet
    {
        $pet = Pet::factory()->create(['name' => 'Luna']);

        return FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $owner->id,
        ])->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function member(LostPet $post, User $user, array $attributes = []): PetPostMember
    {
        return PetPostMember::factory()->create(array_merge([
            'post_type' => $post->getMorphClass(),
            'post_id' => $post->id,
            'user_id' => $user->id,
        ], $attributes));
    }
}
