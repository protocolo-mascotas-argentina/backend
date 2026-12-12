<?php

namespace App\Console\Commands\Testing;

use App\Mail\FoundPetExpiryReminder;
use App\Mail\LostPetExpiryReminder;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class SendTestExpiryReminderEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-test-expiry-reminder-email
                            {type? : Type of email: lost or found (default: lost)}
                            {email? : Email address to send test to}
                            {--pet-id= : Optional Pet ID to use for generating working links}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test expiry reminder email to Mailpit (for testing purposes)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = strtolower($this->argument('type') ?? 'lost');
        $email = $this->argument('email') ?? 'test@example.com';
        $petId = $this->option('pet-id') ?? 999;

        if (! in_array($type, ['lost', 'found'])) {
            $this->error("Invalid type '{$type}'. Must be 'lost' or 'found'.");

            return self::FAILURE;
        }

        $this->info("Sending test {$type} pet expiry reminder email to: {$email}");

        if ($petId === 999) {
            $this->warn("Using fake Pet ID 999 - links won't work. Use --pet-id=<real-id> for working links.");
        }

        if ($type === 'lost') {
            $this->sendLostPetEmail($email, $petId);
        } else {
            $this->sendFoundPetEmail($email, $petId);
        }

        $this->info('✓ Test email sent successfully!');
        $this->line('');
        $this->line('Check Mailpit at: http://localhost:8025');

        return self::SUCCESS;
    }

    protected function sendLostPetEmail(string $email, int $petId): void
    {
        $samplePost = $this->createSampleLostPost();

        $renewUrl = URL::temporarySignedRoute(
            'lost-pet.renew',
            now()->addDays(30),
            ['pet' => $petId]
        );

        $desistUrl = URL::temporarySignedRoute(
            'lost-pet.desist',
            now()->addDays(30),
            ['pet' => $petId]
        );

        $reunitedUrl = route('pet.action.reunited.create', ['pet' => $petId]);

        OutboundMail::send(
            new LostPetExpiryReminder(
                post: $samplePost,
                contactName: 'Usuario de Prueba',
                renewUrl: $renewUrl,
                desistUrl: $desistUrl,
                reunitedUrl: $reunitedUrl,
                daysExpired: 7
            ),
            $email
        );
    }

    protected function sendFoundPetEmail(string $email, int $petId): void
    {
        $samplePost = $this->createSampleFoundPost();

        $renewUrl = URL::temporarySignedRoute(
            'found-pet.renew',
            now()->addDays(30),
            ['pet' => $petId]
        );

        $adoptedUrl = URL::temporarySignedRoute(
            'found-pet.adopted',
            now()->addDays(30),
            ['pet' => $petId]
        );

        $reunitedUrl = route('pet.action.reunited.create', ['pet' => $petId]);

        OutboundMail::send(
            new FoundPetExpiryReminder(
                post: $samplePost,
                contactName: 'Usuario de Prueba',
                renewUrl: $renewUrl,
                adoptedUrl: $adoptedUrl,
                reunitedUrl: $reunitedUrl,
                daysExpired: 7
            ),
            $email
        );
    }

    protected function createSampleLostPost(): LostPet
    {
        // Create a mock LostPet with sample data (not saved to database)
        $pet = new Pet([
            'name' => 'Firulais',
            'breed' => 'Labrador Retriever',
            'species' => 'D',
            'gender' => 'M',
        ]);

        $contact = new Contact([
            'firstname' => 'Juan',
            'lastname' => 'Pérez',
            'email' => 'test@example.com',
            'mobile' => '1234567890',
        ]);

        $lostPet = new LostPet([
            'id' => 999,
            'status' => PostStatus::EXPIRED->value,
            'expires_at' => now()->subDays(7),
            'pet_name' => 'Firulais',
        ]);

        // Set relationships manually
        $lostPet->setRelation('petable', $pet);
        $lostPet->setRelation('contact', $contact);

        return $lostPet;
    }

    protected function createSampleFoundPost(): FoundPet
    {
        // Create a mock FoundPet with sample data (not saved to database)
        $pet = new Pet([
            'name' => 'Luna',
            'breed' => 'Golden Retriever',
            'species' => 'D',
            'gender' => 'F',
        ]);

        $contact = new Contact([
            'firstname' => 'María',
            'lastname' => 'González',
            'email' => 'test@example.com',
            'mobile' => '1234567890',
        ]);

        $foundPet = new FoundPet([
            'id' => 999,
            'status' => PostStatus::EXPIRED->value,
            'expires_at' => now()->subDays(7),
            'pet_name' => 'Luna',
        ]);

        // Set relationships manually
        $foundPet->setRelation('petable', $pet);
        $foundPet->setRelation('contact', $contact);

        return $foundPet;
    }
}
