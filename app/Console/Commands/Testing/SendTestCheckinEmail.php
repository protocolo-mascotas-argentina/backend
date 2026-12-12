<?php

namespace App\Console\Commands\Testing;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Checkin\SendPostCheckin;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

/**
 * Sends a real check-in through the normal path so the link in the email
 * actually opens the answer page. Meant for Mailpit.
 */
class SendTestCheckinEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-test-checkin-email
                            {type? : Post type to check: lost, found or seen (default: lost)}
                            {--pet-id= : MMN of the case to use, defaults to the newest active post of that type}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a check-in email for a real post so it can be reviewed in Mailpit';

    public function handle(SendPostCheckin $sender): int
    {
        $type = strtolower((string) ($this->argument('type') ?? 'lost'));

        if (! in_array($type, ['lost', 'found', 'seen'], true)) {
            $this->error("Invalid type '{$type}'. Must be 'lost', 'found' or 'seen'.");

            return self::FAILURE;
        }

        $post = $this->resolvePost($type);

        if ($post === null) {
            $this->error('No hay una publicación de ese tipo para chequear. Pasá --pet-id=<MMN>.');

            return self::FAILURE;
        }

        $result = $sender->handle($post, null, force: true);

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);
        $this->line("Caso MMN {$post->petable_id} — {$post->pet_name}");
        $this->line('Enlace de respuesta: '.$result['checkin']->url());
        $this->line('Mailpit: http://localhost:8025');

        return self::SUCCESS;
    }

    private function resolvePost(string $type): LostPet|FoundPet|SeenPet|null
    {
        $petId = $this->option('pet-id');

        if ($petId !== null) {
            return Pet::query()->find($petId)?->getCasePost();
        }

        /** @var class-string<LostPet|FoundPet|SeenPet> $model */
        $model = match ($type) {
            'lost' => LostPet::class,
            'found' => FoundPet::class,
            default => SeenPet::class,
        };

        return $model::query()
            ->where('status', PostStatus::ACTIVE->value)
            ->latest('id')
            ->first();
    }
}
