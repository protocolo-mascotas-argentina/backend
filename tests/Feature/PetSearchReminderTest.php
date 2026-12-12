<?php

namespace Tests\Feature;

use App\Console\Commands\Background\SendPetSearchReminders;
use App\Jobs\SendPetSearchReminderJob;
use App\Mail\PetSearchReminderDigest;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\JourneyStep;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SendPetSearchReminders::class)]
class PetSearchReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->seedDueJourneyStep();
    }

    /**
     * The digest only goes out when it carries something. Every case in this
     * file owes one step from day zero, so the assertions here stay about the
     * debounce and grouping rules rather than about the journey.
     */
    private function seedDueJourneyStep(): void
    {
        JourneyStep::factory()->onDay(0)->create(['title' => 'Generá el cartel']);
        JourneyStep::factory()->transit()->onDay(0)->create(['title' => 'Llevala a escanear el chip']);
    }

    public function test_sends_lost_pet_reminder_after_seven_days(): void
    {
        Queue::fake();

        $lostPet = $this->createLostPet([
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
            'search_reminder_sent_at' => null,
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertPushed(SendPetSearchReminderJob::class, function (SendPetSearchReminderJob $job) use ($lostPet): bool {
            return $job->recipientEmail === 'owner@example.com'
                && $job->contactName === 'Owner Name'
                && $job->postRefs === [['type' => 'lost', 'id' => $lostPet->id]];
        });

        $lostPet->refresh();

        $this->assertNotNull($lostPet->search_reminder_sent_at);
    }

    public function test_does_not_send_lost_pet_reminder_before_seven_days(): void
    {
        Queue::fake();

        $this->createLostPet([
            'created_at' => now()->subDays(6),
            'updated_at' => now()->subDays(6),
            'search_reminder_sent_at' => null,
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertNothingPushed();
    }

    public function test_debounces_lost_pet_reminders_for_seven_days(): void
    {
        Queue::fake();

        $this->createLostPet([
            'created_at' => now()->subDays(20),
            'updated_at' => now()->subDays(20),
            'search_reminder_sent_at' => now()->subDays(3),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertNothingPushed();
    }

    public function test_does_not_send_reminder_when_heartbeat_is_within_thirty_days(): void
    {
        Queue::fake();

        $this->createLostPet([
            'created_at' => now()->subDays(40),
            'updated_at' => now()->subDays(40),
            'search_reminder_sent_at' => null,
            'last_heartbeat_at' => now()->subDays(29),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertNothingPushed();
    }

    public function test_sends_reminder_when_heartbeat_is_older_than_thirty_days(): void
    {
        Queue::fake();

        $lostPet = $this->createLostPet([
            'created_at' => now()->subDays(40),
            'updated_at' => now()->subDays(40),
            'search_reminder_sent_at' => null,
            'last_heartbeat_at' => now()->subDays(31),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertPushed(SendPetSearchReminderJob::class, function (SendPetSearchReminderJob $job) use ($lostPet): bool {
            return $job->postRefs === [['type' => 'lost', 'id' => $lostPet->id]];
        });
    }

    public function test_job_uses_contact_email_when_user_email_is_missing(): void
    {
        $contact = Contact::factory()->create([
            'firstname' => 'Ana',
            'email' => 'contact@example.com',
        ]);

        $user = User::factory()->create([
            'name' => 'Owner Name',
            'email' => '',
        ]);

        $lostPet = $this->createLostPet([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
        ]);

        $this->runReminderJob(new SendPetSearchReminderJob('contact@example.com', 'Owner Name', [['type' => 'lost', 'id' => $lostPet->id]]));

        Mail::assertSent(PetSearchReminderDigest::class, function (PetSearchReminderDigest $mail): bool {
            return $mail->posts->pluck('pet_name')->all() === ['Firulais']
                && $mail->contactName === 'Owner Name'
                && $mail->hasTo('contact@example.com');
        });
    }

    public function test_sends_found_pet_reminder_after_debounce_window(): void
    {
        Queue::fake();

        $foundPet = $this->createFoundPet([
            'created_at' => now()->subDays(15),
            'updated_at' => now()->subDays(15),
            'search_reminder_sent_at' => now()->subDays(8),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertPushed(SendPetSearchReminderJob::class, function (SendPetSearchReminderJob $job) use ($foundPet): bool {
            return $job->recipientEmail === 'owner@example.com'
                && $job->postRefs === [['type' => 'found', 'id' => $foundPet->id]];
        });

        $foundPet->refresh();

        $this->assertNotNull($foundPet->search_reminder_sent_at);
    }

    public function test_does_not_send_reminders_for_non_active_posts(): void
    {
        Queue::fake();

        $this->createFoundPet([
            'status' => PostStatus::REUNITED->value,
            'created_at' => now()->subDays(15),
            'updated_at' => now()->subDays(15),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertNothingPushed();
    }

    public function test_groups_multiple_posts_for_same_email_into_single_job(): void
    {
        Queue::fake();

        $user = User::factory()->create([
            'name' => 'Owner Name',
            'email' => 'owner@example.com',
        ]);

        $lostPet = $this->createLostPet([
            'user_id' => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $foundPet = $this->createFoundPet([
            'user_id' => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertPushed(SendPetSearchReminderJob::class, 1);
        Queue::assertPushed(SendPetSearchReminderJob::class, function (SendPetSearchReminderJob $job) use ($lostPet, $foundPet): bool {
            return $job->recipientEmail === 'owner@example.com'
                && $job->postRefs === [
                    ['type' => 'lost', 'id' => $lostPet->id],
                    ['type' => 'found', 'id' => $foundPet->id],
                ];
        });

        $lostPet->refresh();
        $foundPet->refresh();

        $this->assertNotNull($lostPet->search_reminder_sent_at);
        $this->assertNotNull($foundPet->search_reminder_sent_at);
    }

    public function test_command_limit_caps_number_of_processed_posts(): void
    {
        Queue::fake();

        $firstLostPet = $this->createLostPet([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $secondLostPet = $this->createLostPet([
            'user_id' => User::factory()->create([
                'name' => 'Second Owner',
                'email' => 'second-owner@example.com',
            ])->id,
            'contact_id' => Contact::factory()->create([
                'firstname' => 'Second',
                'email' => 'second-contact@example.com',
            ])->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        Artisan::call(SendPetSearchReminders::class, ['limit' => 1]);

        Queue::assertPushed(SendPetSearchReminderJob::class, 1);
        Queue::assertPushed(SendPetSearchReminderJob::class, function (SendPetSearchReminderJob $job) use ($firstLostPet): bool {
            return $job->postRefs === [['type' => 'lost', 'id' => $firstLostPet->id]];
        });

        $firstLostPet->refresh();
        $secondLostPet->refresh();

        $this->assertNotNull($firstLostPet->search_reminder_sent_at);
        $this->assertNull($secondLostPet->search_reminder_sent_at);
    }

    public function test_grouped_email_mentions_expired_active_post_when_expiry_is_past(): void
    {
        Carbon::setTestNow(now());

        $lostPet = $this->createLostPet([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
            'expires_at' => now()->subDay(),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->runReminderJob(new SendPetSearchReminderJob('owner@example.com', 'Owner Name', [['type' => 'lost', 'id' => $lostPet->id]]));

        Mail::assertSent(PetSearchReminderDigest::class, function (PetSearchReminderDigest $mail): bool {
            $html = $mail->render();

            return str_contains($html, 'Tu publicación está vencida')
                && $mail->posts->pluck('pet_name')->all() === ['Firulais'];
        });
    }

    public function test_grouped_email_contains_multiple_posts_for_same_recipient(): void
    {
        $user = User::factory()->create([
            'name' => 'Owner Name',
            'email' => 'owner@example.com',
        ]);

        $lostPet = $this->createLostPet([
            'user_id' => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $foundPet = $this->createFoundPet([
            'user_id' => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $this->runReminderJob(new SendPetSearchReminderJob('owner@example.com', 'Owner Name', [
            ['type' => 'lost', 'id' => $lostPet->id],
            ['type' => 'found', 'id' => $foundPet->id],
        ]));

        Mail::assertSent(PetSearchReminderDigest::class, function (PetSearchReminderDigest $mail): bool {
            $html = $mail->render();

            return $mail->hasTo('owner@example.com')
                && $mail->posts->pluck('pet_name')->all() === ['Firulais', 'Manchas']
                && str_contains($html, 'Seguimos buscando a Firulais')
                && str_contains($html, 'Seguimos buscando a su familia');
        });
    }

    public function test_grouped_email_copy_is_written_with_spanish_accents(): void
    {
        $user = User::factory()->create([
            'name' => 'Owner Name',
            'email' => 'owner@example.com',
        ]);

        $lostPet = $this->createLostPet([
            'user_id' => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $foundPet = $this->createFoundPet([
            'user_id' => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $this->runReminderJob(new SendPetSearchReminderJob('owner@example.com', 'Owner Name', [
            ['type' => 'lost', 'id' => $lostPet->id],
            ['type' => 'found', 'id' => $foundPet->id],
        ]));

        Mail::assertSent(PetSearchReminderDigest::class, function (PetSearchReminderDigest $mail): bool {
            $html = $mail->render();

            $accented = [
                'Seguimos acompañando la búsqueda',
                'para acompañarte con tus publicaciones',
                'Si ya pasó algo, contánoslo',
                'Renovar publicación',
                'Contarnos qué pasó',
                'Si todavía la tenés con vos',
                'Generá el cartel',
            ];

            foreach ($accented as $copy) {
                if (! str_contains($html, $copy)) {
                    return false;
                }
            }

            $unaccented = ['acompanando', 'busqueda', 'publicacion', 'proximos', 'que paso'];

            foreach ($unaccented as $copy) {
                if (preg_match('/\b'.preg_quote($copy, '/').'\b/u', $html) === 1) {
                    return false;
                }
            }

            return $mail->envelope()->subject === 'Seguimos acompañando la búsqueda de tus publicaciones';
        });
    }

    public function test_does_not_send_when_no_step_is_due_and_the_post_is_still_valid(): void
    {
        Queue::fake();

        JourneyStep::query()->update(['day_offset' => 90]);

        $lostPet = $this->createLostPet([
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
            'expires_at' => now()->addDays(10),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertNothingPushed();

        $lostPet->refresh();

        $this->assertNull($lostPet->search_reminder_sent_at, 'A suppressed reminder must stay eligible for the next run.');
    }

    public function test_sends_when_nothing_is_due_but_the_post_expired(): void
    {
        Queue::fake();

        JourneyStep::query()->update(['day_offset' => 90]);

        $lostPet = $this->createLostPet([
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
            'expires_at' => now()->subDay(),
        ]);

        Artisan::call(SendPetSearchReminders::class);

        Queue::assertPushed(SendPetSearchReminderJob::class, function (SendPetSearchReminderJob $job) use ($lostPet): bool {
            return $job->postRefs === [['type' => 'lost', 'id' => $lostPet->id]];
        });
    }

    /**
     * The job resolves the journey digest from the container, so tests run it
     * through the container too instead of calling handle() bare.
     */
    private function runReminderJob(SendPetSearchReminderJob $job): void
    {
        $this->app->call([$job, 'handle']);
    }

    private function createLostPet(array $overrides = []): LostPet
    {
        $userId = $overrides['user_id'] ?? User::factory()->create([
            'name' => 'Owner Name',
            'email' => 'owner@example.com',
        ])->id;

        $contactId = $overrides['contact_id'] ?? Contact::factory()->create([
            'firstname' => 'Ana',
            'email' => 'contact@example.com',
        ])->id;

        $petId = $overrides['petable_id'] ?? Pet::factory()->create(['name' => 'Firulais'])->id;

        return LostPet::factory()->create(array_merge([
            'user_id' => $userId,
            'contact_id' => $contactId,
            'petable_id' => $petId,
            'petable_type' => Pet::class,
            'pet_name' => 'Firulais',
            'status' => PostStatus::ACTIVE->value,
            'search_reminder_sent_at' => null,
            'last_heartbeat_at' => now()->subDays(31),
        ], $overrides));
    }

    private function createFoundPet(array $overrides = []): FoundPet
    {
        $userId = $overrides['user_id'] ?? User::factory()->create([
            'name' => 'Owner Name',
            'email' => 'owner@example.com',
        ])->id;

        $contactId = $overrides['contact_id'] ?? Contact::factory()->create([
            'firstname' => 'Ana',
            'email' => 'contact@example.com',
        ])->id;

        $petId = $overrides['petable_id'] ?? Pet::factory()->create(['name' => 'Manchas'])->id;

        return FoundPet::factory()->create(array_merge([
            'user_id' => $userId,
            'contact_id' => $contactId,
            'petable_id' => $petId,
            'petable_type' => Pet::class,
            'pet_name' => 'Manchas',
            'status' => PostStatus::ACTIVE->value,
            'search_reminder_sent_at' => null,
            'last_heartbeat_at' => now()->subDays(31),
        ], $overrides));
    }
}
