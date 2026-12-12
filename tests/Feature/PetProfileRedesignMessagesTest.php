<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\Conversation;
use App\Models\LostPet;
use App\Models\Message;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\View\Components\Inbox\PostCta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetController::class)]
#[CoversClass(PostCta::class)]
class PetProfileRedesignMessagesTest extends TestCase
{
    use DatabaseTransactions;

    private function makeLostPet(?int $userId = null): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);
        LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(30),
            'user_id' => $userId ?? User::factory()->create()->id,
        ]);

        return $pet->refresh();
    }

    /**
     * A one-way message from before the inbox had threads, as the migration left it.
     */
    private function leaveMessage(Pet $pet, array $attributes = []): Message
    {
        $conversation = Conversation::factory()->legacy()->create([
            'subject_type' => LostPet::class,
            'subject_id' => $pet->lostPet->id,
        ]);

        $conversation->participants()->create(['user_id' => $pet->lostPet->user_id]);

        return $pet->lostPet->messages()->save(
            Message::factory()->make(array_merge([
                'conversation_id' => $conversation->id,
                'name' => 'Vecina Marta',
                'body' => 'Vi a Toby cerca de la plaza esta mañana.',
                'mobile' => '1155667788',
            ], $attributes))
        );
    }

    private function userWithPermission(string $permission): User
    {
        Permission::findOrCreate($permission);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);

        return $user;
    }

    public function test_owner_sees_the_messages_thread(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);
        $this->leaveMessage($pet);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Mensajes recibidos')
            ->assertSee('data-nav="Mensajes"', false)
            ->assertSee('Vecina Marta')
            ->assertSee('Vi a Toby cerca de la plaza esta mañana.');
    }

    public function test_guest_does_not_see_the_messages_thread_nor_alert(): void
    {
        $pet = $this->makeLostPet();
        $this->leaveMessage($pet);

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Mensajes recibidos')
            ->assertDontSee('data-nav="Mensajes"', false)
            ->assertDontSee('Hay Mensajes')
            ->assertDontSee('Vecina Marta');
    }

    public function test_regular_user_does_not_see_the_messages_thread(): void
    {
        $pet = $this->makeLostPet();
        $this->leaveMessage($pet);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee('Mensajes recibidos')
            ->assertDontSee('Vecina Marta');
    }

    public function test_staff_sees_the_messages_thread(): void
    {
        $pet = $this->makeLostPet();
        $this->leaveMessage($pet);

        $this->actingAs($this->userWithPermission('edit pet'))
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Mensajes recibidos')
            ->assertSee('Vecina Marta');
    }

    public function test_owner_does_not_see_sensitive_contact_but_system_does(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);
        $this->leaveMessage($pet, ['mobile' => '1155667788']);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Vecina Marta')
            ->assertDontSee('1155667788');

        $this->actingAs($this->userWithPermission('system'))
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('1155667788');
    }

    public function test_owner_opens_the_thread_from_the_pet_page(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);
        $message = $this->leaveMessage($pet);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertSee(route('inbox.show', $message->conversation_id), false);
    }

    public function test_guest_is_invited_to_log_in_to_write(): void
    {
        $pet = $this->makeLostPet();

        $this->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('data-inbox-cta="guest"', false)
            ->assertSee(route('inbox.compose', $pet), false)
            ->assertDontSee('message_nin', false);
    }

    public function test_member_sees_the_write_button(): void
    {
        $pet = $this->makeLostPet();

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertSee('data-inbox-cta="start"', false)
            ->assertSee('Escribile a la familia');
    }

    public function test_owner_is_pointed_to_their_inbox_instead(): void
    {
        $owner = User::factory()->create();
        $pet = $this->makeLostPet($owner->id);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertSee('data-inbox-cta="owner"', false);
    }
}
