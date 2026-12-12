<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Events\ReunitedPetSubmitted;
use App\Listeners\NotifyModeratorsOfPendingReunion;
use App\Models\FormSubmission;
use App\Models\NotificationPreference;
use App\Models\Pet;
use App\Models\User;
use App\Services\Notifications\NotificationCenter;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(NotifyModeratorsOfPendingReunion::class)]
class PendingReunionModeratorNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_moderator_gets_a_bell_notification_for_a_pending_report(): void
    {
        $moderator = $this->moderator();
        $otherModerator = $this->moderator();
        $bystander = User::factory()->create();

        $pet = $this->pet();

        $this->handle($pet, pendingApproval: true);

        $this->assertCount(1, $moderator->refresh()->notifications);
        $this->assertCount(1, $otherModerator->refresh()->notifications);
        $this->assertCount(0, $bystander->refresh()->notifications);

        $item = app(NotificationCenter::class)->feed($moderator)->first();

        $this->assertSame(NotificationType::ModerationQueue, $item->type);
        $this->assertSame('Reencuentro pendiente de aprobación', $item->title);
        $this->assertStringContainsString('Firulais (MMN'.$pet->id.')', (string) $item->body);
        $this->assertSame(route('admin.reunited.index'), $item->url);
        $this->assertSame(1, app(NotificationCenter::class)->unreadCount($moderator));
    }

    public function test_a_report_applied_on_the_spot_does_not_ring_the_bell(): void
    {
        $moderator = $this->moderator();

        $this->handle($this->pet(), pendingApproval: false);

        $this->assertCount(0, $moderator->refresh()->notifications);
    }

    public function test_a_moderator_who_disabled_the_type_is_skipped(): void
    {
        $moderator = $this->moderator();

        NotificationPreference::create([
            'user_id' => $moderator->id,
            'type' => NotificationType::ModerationQueue->value,
            'enabled' => false,
            'muted' => false,
        ]);

        $this->handle($this->pet(), pendingApproval: true);

        $this->assertCount(0, $moderator->refresh()->notifications);
    }

    public function test_the_event_is_wired_to_the_listener(): void
    {
        config(['services.telegram-bot-api.chat_id' => null]);

        $moderator = $this->moderator();
        $pet = $this->pet();

        event(new ReunitedPetSubmitted($this->submission(), $pet, true));

        $this->assertCount(1, $moderator->refresh()->notifications);
    }

    private function handle(Pet $pet, bool $pendingApproval): void
    {
        app(NotifyModeratorsOfPendingReunion::class)->handle(
            new ReunitedPetSubmitted($this->submission(), $pet, $pendingApproval)
        );
    }

    private function pet(): Pet
    {
        return Pet::factory()->create([
            'species' => Species::DOG->value,
            'name' => 'Firulais',
        ]);
    }

    private function submission(): FormSubmission
    {
        return FormSubmission::create([
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode(['story' => 'Volvió a casa']),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ]);
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('view reunited');
        $user->givePermissionTo('view reunited');

        return $user;
    }
}
