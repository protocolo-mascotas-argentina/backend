<?php

namespace Tests\Feature;

use App\Console\Commands\Background\BackfillCredentialInvites;
use App\Console\Commands\Background\CheckCredentialsExpiry;
use App\Console\Commands\Background\CleanupCredentialDrafts;
use App\Console\Commands\Background\SendCredentialExpiryReminders;
use App\Console\Commands\Background\SendCredentialInvites;
use App\Enums\CaseType;
use App\Mail\CredentialExpiryReminderEmail;
use App\Mail\CredentialInviteEmail;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\ReunitedPet;
use App\Utils\Enums\CredentialStatus;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(CheckCredentialsExpiry::class)]
#[CoversClass(SendCredentialExpiryReminders::class)]
#[CoversClass(CleanupCredentialDrafts::class)]
#[CoversClass(SendCredentialInvites::class)]
#[CoversClass(BackfillCredentialInvites::class)]
class CredentialLifecycleCommandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_expiry_command_moves_cards_into_grace_and_then_out_of_it(): void
    {
        $grace = PetCredential::factory()->create(['expires_at' => now()->subDays(3)]);
        $gone = PetCredential::factory()->create(['expires_at' => now()->subDays(45)]);
        $fine = PetCredential::factory()->create(['expires_at' => now()->addMonths(3)]);

        $this->artisan('app:check-credentials-expiry')->assertSuccessful();

        $this->assertSame(CredentialStatus::Grace, $grace->refresh()->status);
        $this->assertSame(CredentialStatus::Expired, $gone->refresh()->status);
        $this->assertSame(CredentialStatus::Active, $fine->refresh()->status);
    }

    public function test_reminders_go_out_once_per_milestone(): void
    {
        $contact = Contact::factory()->create(['email' => 'familia@example.com']);

        PetCredential::factory()->create([
            'contact_id' => $contact->id,
            'expires_at' => now()->addDays(30)->setTime(9, 0),
        ]);

        $this->artisan('app:send-credential-expiry-reminders')->assertSuccessful();
        Mail::assertSent(CredentialExpiryReminderEmail::class, 1);

        $this->artisan('app:send-credential-expiry-reminders')->assertSuccessful();
        Mail::assertSent(CredentialExpiryReminderEmail::class, 1);
    }

    public function test_the_day_after_expiry_gets_its_own_reminder(): void
    {
        $contact = Contact::factory()->create(['email' => 'familia@example.com']);

        PetCredential::factory()->create([
            'contact_id' => $contact->id,
            'expires_at' => now()->subDay()->setTime(9, 0),
        ]);

        $this->artisan('app:send-credential-expiry-reminders')->assertSuccessful();

        Mail::assertSent(CredentialExpiryReminderEmail::class, 1);
    }

    public function test_cleanup_drops_the_photos_of_stale_drafts_but_keeps_the_submission(): void
    {
        $eventId = date('Ymd').'-CD-'.Str::random(20);

        $submission = FormSubmission::query()->create([
            'type' => FormType::CREDENTIAL_DOG->value,
            'form_id' => 'credential-D-v2',
            'event_id' => $eventId,
            'payload' => json_encode(['pet_name' => 'Rocco']),
        ]);

        $submission->forceFill(['created_at' => now()->subDays(45)])->save();

        $folder = public_path('storage/uploads/'.$eventId);
        File::makeDirectory($folder, 0755, true);
        File::put($folder.'/photo.jpg', 'x');

        $this->artisan('app:cleanup-credential-drafts')->assertSuccessful();

        $this->assertFalse(File::isDirectory($folder));
        $this->assertNotNull($submission->fresh());
    }

    public function test_reunited_families_are_invited_once_the_dust_settles(): void
    {
        $pet = Pet::factory()->create(['name' => 'Rocco']);
        $contact = Contact::factory()->create(['email' => 'familia@example.com']);

        $lost = LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'contact_id' => $contact->id,
        ]);

        $reunion = ReunitedPet::query()->create([
            'token' => Str::random(20),
            'species' => $pet->species,
            'gender' => $pet->gender,
            'pet_name' => $pet->name,
            'reunited_at' => now()->subDays(4),
            'reported_at' => now()->subDays(4),
            'lost_id' => $lost->id,
        ]);
        $reunion->forceFill(['created_at' => now()->subDays(4)])->save();

        $this->artisan('app:send-credential-invites')->assertSuccessful();

        Mail::assertSent(CredentialInviteEmail::class, function (CredentialInviteEmail $mail): bool {
            $mail->render();

            return true;
        });
        $this->assertNotNull($reunion->refresh()->credential_invited_at);

        Mail::fake();
        $this->artisan('app:send-credential-invites')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_the_backlog_goes_out_oldest_first_and_never_twice(): void
    {
        $oldest = $this->reunionFromMonthsAgo('Coco', 'coco@example.com', 10);
        $middle = $this->reunionFromMonthsAgo('Nina', 'nina@example.com', 6);
        $newest = $this->reunionFromMonthsAgo('Toto', 'toto@example.com', 2);

        $this->artisan('app:backfill-credential-invites', ['--limit' => 2])->assertSuccessful();

        Mail::assertSent(CredentialInviteEmail::class, 2);
        $this->assertNotNull($oldest->refresh()->credential_invited_at);
        $this->assertNotNull($middle->refresh()->credential_invited_at);
        $this->assertNull($newest->refresh()->credential_invited_at);

        Mail::fake();
        $this->artisan('app:backfill-credential-invites', ['--limit' => 2])->assertSuccessful();

        Mail::assertSent(CredentialInviteEmail::class, 1);
        $this->assertNotNull($newest->refresh()->credential_invited_at);

        Mail::fake();
        $this->artisan('app:backfill-credential-invites', ['--limit' => 2])->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_one_address_takes_a_single_slot_per_run(): void
    {
        $first = $this->reunionFromMonthsAgo('Uno', 'refugio@example.com', 9);
        $second = $this->reunionFromMonthsAgo('Dos', 'refugio@example.com', 8);

        $this->artisan('app:backfill-credential-invites', ['--limit' => 5])->assertSuccessful();

        Mail::assertSent(CredentialInviteEmail::class, 1);
        $this->assertNotNull($first->refresh()->credential_invited_at);
        $this->assertNull($second->refresh()->credential_invited_at);

        Mail::fake();
        $this->artisan('app:backfill-credential-invites', ['--limit' => 5])->assertSuccessful();

        Mail::assertSent(CredentialInviteEmail::class, 1);
        $this->assertNotNull($second->refresh()->credential_invited_at);
    }

    public function test_a_dry_run_sends_nothing_and_leaves_the_backlog_where_it_was(): void
    {
        $reunion = $this->reunionFromMonthsAgo('Lola', 'lola@example.com', 7);

        $this->artisan('app:backfill-credential-invites', ['--dry-run' => true])->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNull($reunion->refresh()->credential_invited_at);
    }

    private function reunionFromMonthsAgo(string $petName, string $email, int $months): ReunitedPet
    {
        $pet = Pet::factory()->create(['name' => $petName]);
        $contact = Contact::factory()->create(['email' => $email]);

        $lost = LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'contact_id' => $contact->id,
        ]);

        $reunion = ReunitedPet::query()->create([
            'token' => Str::random(20),
            'species' => $pet->species,
            'gender' => $pet->gender,
            'pet_name' => $pet->name,
            'reunited_at' => now()->subMonths($months),
            'reported_at' => now()->subMonths($months),
            'lost_id' => $lost->id,
        ]);

        $reunion->forceFill(['created_at' => now()->subMonths($months)])->save();

        return $reunion;
    }

    public function test_a_pet_that_already_has_a_credential_is_not_invited(): void
    {
        $pet = Pet::factory()->create();
        $contact = Contact::factory()->create(['email' => 'familia@example.com']);

        PetCredential::factory()->forPet($pet)->create();

        $lost = LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'contact_id' => $contact->id,
        ]);

        $reunion = ReunitedPet::query()->create([
            'token' => Str::random(20),
            'species' => $pet->species,
            'gender' => $pet->gender,
            'pet_name' => $pet->name,
            'reunited_at' => now()->subDays(4),
            'reported_at' => now()->subDays(4),
            'lost_id' => $lost->id,
        ]);
        $reunion->forceFill(['created_at' => now()->subDays(4)])->save();

        $this->artisan('app:send-credential-invites')->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNotNull($reunion->refresh()->credential_invited_at);
    }
}
