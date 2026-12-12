<?php

namespace App\Events;

use App\Models\Pet;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostRenewed
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @var array<int, mixed>
     */
    public array $posts;

    /**
     * Create a new event instance. A quiet renewal (one a velita triggered)
     * skips the staff Telegram notice, which would otherwise ring every day.
     */
    public function __construct(
        public ?User $user,
        public ?Pet $pet = null,
        public mixed $post = null,
        array $posts = [],
        public bool $quiet = false,
    ) {
        $this->posts = $posts;

        if ($this->post !== null && $this->posts === []) {
            $this->posts = [$this->post];
        }
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
