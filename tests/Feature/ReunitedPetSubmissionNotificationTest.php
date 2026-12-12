<?php

namespace Tests\Feature;

use App\Events\ReunitedPetSubmitted;
use App\Http\Controllers\ReunitedPetController;
use App\Listeners\NotifyReunitedPetSubmission;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\ReunitedPetSubmissionReceived;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\MocksRecaptcha;
use Tests\TestCase;

#[CoversClass(ReunitedPetController::class)]
#[CoversClass(NotifyReunitedPetSubmission::class)]
#[CoversClass(ReunitedPetSubmissionReceived::class)]
class ReunitedPetSubmissionNotificationTest extends TestCase
{
    use MocksRecaptcha;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeRecaptcha();
    }

    private function pet(): Pet
    {
        $pet = Pet::factory()->create([
            'species' => Species::DOG->value,
            'name' => 'Firulais',
        ]);

        LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);

        return $pet->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'g-recaptcha-response' => 'test-token',
            'day' => now()->day,
            'month' => now()->month,
            'year' => now()->year,
            'story' => str_repeat('Volvió a casa gracias a la difusión de la comunidad. ', 3),
        ];
    }

    private function submission(bool $withUser): FormSubmission
    {
        return FormSubmission::create([
            'user_id' => $withUser ? User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com'])->id : null,
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode([
                'story' => 'Volvió a casa',
                'contact_name' => 'Juan',
                'contact_email' => 'juan@example.com',
            ]),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ]);
    }

    public function test_authenticated_submission_dispatches_event_as_processed(): void
    {
        Event::fake([ReunitedPetSubmitted::class]);

        $pet = $this->pet();

        $this->actingAs(User::factory()->create())
            ->post(route('pet.action.reunited.store', $pet), $this->payload())
            ->assertOk();

        Event::assertDispatched(
            ReunitedPetSubmitted::class,
            fn (ReunitedPetSubmitted $event) => $event->pet->id === $pet->id
                && $event->pendingApproval === false
        );
    }

    public function test_guest_submission_dispatches_event_as_pending_approval(): void
    {
        Event::fake([ReunitedPetSubmitted::class]);

        $pet = $this->pet();

        $this->post(route('pet.action.reunited.store', $pet), $this->payload() + [
            'contact_name' => 'Juan Perez',
            'contact_email' => 'juan@example.com',
            'contact_email_confirmation' => 'juan@example.com',
        ])->assertOk();

        Event::assertDispatched(
            ReunitedPetSubmitted::class,
            fn (ReunitedPetSubmitted $event) => $event->pet->id === $pet->id
                && $event->pendingApproval === true
        );
    }

    public function test_listener_notifies_admin_chat(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => '-100123']);

        $pet = $this->pet();

        app(NotifyReunitedPetSubmission::class)->handle(
            new ReunitedPetSubmitted($this->submission(false), $pet, true)
        );

        Notification::assertSentOnDemand(
            ReunitedPetSubmissionReceived::class,
            fn (ReunitedPetSubmissionReceived $notification, array $channels, AnonymousNotifiable $notifiable) => $notification->pendingApproval === true
                && $notifiable->routes['telegram'] === '-100123'
        );
    }

    public function test_listener_is_skipped_without_admin_chat_id(): void
    {
        Notification::fake();
        config(['services.telegram-bot-api.chat_id' => null]);

        app(NotifyReunitedPetSubmission::class)->handle(
            new ReunitedPetSubmitted($this->submission(false), $this->pet(), true)
        );

        Notification::assertNothingSent();
    }

    public function test_pending_message_points_moderators_to_the_queue(): void
    {
        $notification = new ReunitedPetSubmissionReceived($this->submission(false), $this->pet(), true);

        $payload = $notification->toTelegram(new AnonymousNotifiable)->toArray();

        $this->assertStringContainsString('pendiente de aprobación', $payload['text']);
        $this->assertStringContainsString('Juan (juan@example.com)', $payload['text']);
        $this->assertStringContainsString(route('admin.reunited.index'), json_decode($payload['reply_markup'], true)['inline_keyboard'][0][0]['url']);
    }

    public function test_processed_message_names_the_reporting_user(): void
    {
        $pet = $this->pet();

        $notification = new ReunitedPetSubmissionReceived($this->submission(true), $pet, false);

        $payload = $notification->toTelegram(new AnonymousNotifiable)->toArray();

        $this->assertStringContainsString('declarado y aplicado', $payload['text']);
        $this->assertStringContainsString('Ana (ana@example.com)', $payload['text']);
        $this->assertStringContainsString(route('pet.profile', $pet), json_decode($payload['reply_markup'], true)['inline_keyboard'][0][0]['url']);
    }
}
