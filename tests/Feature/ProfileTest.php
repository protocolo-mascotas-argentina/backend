<?php

namespace Tests\Feature;

use App\Actions\ChangeAccountEmail;
use App\Http\Controllers\ProfileController;
use App\Mail\AccountDeletedEmail;
use App\Mail\WelcomeEmail;
use App\Models\Contact;
use App\Models\LostPet;
use App\Models\PageHit;
use App\Models\User;
use App\Notifications\AccountDeletedTelegram;
use App\Services\AccountDeletion\DeleteAccountService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(User::class)]
#[CoversClass(ProfileController::class)]
#[CoversClass(DeleteAccountService::class)]
class ProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(
            Mail::queued(WelcomeEmail::class, fn (WelcomeEmail $mail) => $mail->hasTo('test@example.com'))->isNotEmpty()
            || Mail::sent(WelcomeEmail::class, fn (WelcomeEmail $mail) => $mail->hasTo('test@example.com'))->isNotEmpty()
        );
    }

    public function test_profile_email_changes_share_the_hourly_cap(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        foreach (range(1, ChangeAccountEmail::MAX_CHANGES_PER_HOUR) as $attempt) {
            $this->actingAs($user)->patch('/profile', ['name' => 'Test User', 'email' => "try{$attempt}@example.com"])
                ->assertSessionHasNoErrors();
        }

        $this->actingAs($user)->from('/profile')->patch('/profile', ['name' => 'Another Name', 'email' => 'one-more@example.com'])
            ->assertSessionHasErrors('email');

        $user->refresh();

        $this->assertSame('try3@example.com', $user->email);
        $this->assertSame('Test User', $user->name);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
        Mail::assertNothingOutgoing();
    }

    public function test_user_can_delete_their_account(): void
    {
        Mail::fake();
        Notification::fake();

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'reason' => 'Ya encontré a mi mascota y no necesito más la plataforma.',
                'confirm_phrase' => 'ELIMINAR',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull(User::find($user->id));

        Mail::assertSent(AccountDeletedEmail::class);
    }

    public function test_short_reason_blocks_deletion(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'reason' => 'corto',
                'confirm_phrase' => 'ELIMINAR',
            ]);

        $response
            ->assertSessionHasErrors('reason')
            ->assertRedirect('/profile');

        $this->assertNotNull(User::find($user->id));
    }

    public function test_wrong_confirm_phrase_blocks_deletion(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'reason' => 'Motivo válido con más de veinte caracteres.',
                'confirm_phrase' => 'borrar',
            ]);

        $response
            ->assertSessionHasErrors('confirm_phrase')
            ->assertRedirect('/profile');

        $this->assertNotNull(User::find($user->id));
    }

    public function test_account_anonymized_when_hard_delete_blocked(): void
    {
        $user = User::factory()->create();
        $originalEmail = $user->email;
        $userId = $user->id;

        $service = new class extends DeleteAccountService
        {
            public function execute(User $user, string $reason): array
            {
                $reflection = new \ReflectionMethod(parent::class, 'anonymizeUser');
                $reflection->invoke($this, $user);

                return [
                    'user_id' => $user->id,
                    'deleted_email' => $user->email,
                    'deleted_name' => $user->name,
                    'reason' => $reason,
                    'outcome' => 'anonymized',
                    'contacts_anonymized' => 0,
                    'lost_pets_detached' => 0,
                    'found_pets_detached' => 0,
                    'seen_pets_detached' => 0,
                ];
            }
        };

        $summary = $service->execute($user, 'Motivo válido con suficientes caracteres totales.');

        $this->assertSame('anonymized', $summary['outcome']);

        $fresh = User::find($userId);
        $this->assertNotNull($fresh);
        $this->assertNotNull($fresh->anonymized_at);
        $this->assertNotSame($originalEmail, $fresh->email);
        $this->assertStringContainsString('deleted-', $fresh->email);
        $this->assertSame('Cuenta eliminada', $fresh->name);
    }

    public function test_account_deletion_detaches_user_from_posts_and_anonymizes_contacts(): void
    {
        Mail::fake();
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => 'test-chat-id']);

        $user = User::factory()->create();
        $contact = Contact::factory()->create(['user_id' => $user->id]);
        $lostPet = LostPet::factory()->create([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
        ]);

        $this->actingAs($user)
            ->delete('/profile', [
                'reason' => 'No quiero seguir usando la plataforma actualmente.',
                'confirm_phrase' => 'ELIMINAR',
            ])
            ->assertRedirect('/');

        $lostPet->refresh();
        $contact->refresh();

        $this->assertNull($lostPet->user_id);
        $this->assertSame($contact->id, $lostPet->contact_id);
        $this->assertSame('Cuenta', $contact->firstname);
        $this->assertSame('eliminada', $contact->lastname);
        $this->assertNull($contact->email);
        $this->assertNull($contact->mobile);
        $this->assertNull($contact->user_id);

        Notification::assertSentOnDemand(AccountDeletedTelegram::class);
    }

    public function test_account_deletion_purges_the_visit_log_that_only_pointed_at_that_person(): void
    {
        Mail::fake();
        Notification::fake();

        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = PageHit::query()->create([
            'user_id' => $user->id,
            'ip_address' => '203.0.113.10',
            'hit_at' => now(),
            'identifier' => 'home',
        ]);
        $theirs = PageHit::query()->create([
            'user_id' => $other->id,
            'ip_address' => '203.0.113.11',
            'hit_at' => now(),
            'identifier' => 'home',
        ]);

        $this->actingAs($user)
            ->delete('/profile', [
                'reason' => 'No quiero seguir usando la plataforma actualmente.',
                'confirm_phrase' => 'ELIMINAR',
            ])
            ->assertRedirect('/');

        $this->assertDatabaseMissing('page_hits', ['id' => $mine->id]);
        $this->assertDatabaseHas('page_hits', ['id' => $theirs->id]);
    }
}
