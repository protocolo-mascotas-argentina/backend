<?php

namespace Tests\Feature\Inbox;

use App\Models\Conversation;
use App\Models\LostPet;
use App\Models\Message;
use App\Models\Pet;
use App\Models\User;
use App\Services\Inbox\Inbox;
use App\Utils\Enums\PostStatus;
use Spatie\Permission\Models\Permission;

trait BuildsInboxThreads
{
    protected function lostPost(?User $owner = null, array $attributes = []): LostPet
    {
        $pet = Pet::factory()->create(['name' => 'Toby']);

        return LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $owner?->id,
        ], $attributes))->refresh();
    }

    /**
     * @return array{0: Conversation, 1: User, 2: User}
     */
    protected function postThread(string $body = 'Creo que vi a Toby en la plaza.'): array
    {
        $owner = User::factory()->create(['name' => 'Familia Pérez']);
        $finder = User::factory()->create(['name' => 'Marta Gómez']);

        $conversation = app(Inbox::class)->startAbout($finder, $this->lostPost($owner), $body);

        return [$conversation->fresh(), $owner, $finder];
    }

    protected function legacyThread(LostPet $post, array $attributes = []): Conversation
    {
        $conversation = Conversation::factory()->legacy()->create([
            'subject_type' => LostPet::class,
            'subject_id' => $post->id,
        ]);

        $message = Message::factory()->make(array_merge(['conversation_id' => $conversation->id], $attributes));
        $message->messageable()->associate($post);
        $message->save();

        if ($post->user_id !== null) {
            $conversation->participants()->create(['user_id' => $post->user_id]);
        }

        return $conversation->fresh();
    }

    protected function moderator(): User
    {
        Permission::findOrCreate('manage messages');

        $user = User::factory()->create(['name' => 'Moderadora Ana']);
        $user->givePermissionTo('manage messages');

        return $user;
    }
}
