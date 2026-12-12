<?php

namespace App\Console\Commands;

use App\Models\LostPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

class ListExpiredLostPets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:list-expired-lost-pets {--days=30 : Number of days to look back}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List all lost pet posts that expired within the last N days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');

        $this->info("Fetching lost pets that expired within the last {$days} days...");
        $this->newLine();

        $expiredPets = LostPet::query()
            ->with(['petable', 'location', 'user'])
            ->where('status', PostStatus::ACTIVE->value)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', now()->subDays($days))
            ->whereDate('expires_at', '<', now())
            ->orderBy('expires_at', 'desc')
            ->get();

        if ($expiredPets->isEmpty()) {
            $this->warn("No expired lost pets found in the last {$days} days.");

            return self::SUCCESS;
        }

        $this->info("Found {$expiredPets->count()} expired lost pet(s)");
        $this->newLine();

        $rows = [];

        foreach ($expiredPets as $lostPet) {
            $pet = $lostPet->petable;
            $location = $lostPet->location;
            $user = $lostPet->user;

            $daysLost = $lostPet->lost_at ? now()->diffInDays($lostPet->lost_at) : 'N/A';
            $locationName = $this->formatLocation($location);
            $registeredUser = $user && $user->email ? 'Yes' : 'No';
            $gender = $this->formatGender($lostPet->gender);

            $rows[] = [
                $pet ? $pet->id : 'N/A',
                $lostPet->pet_name ?? 'N/A',
                $gender,
                $daysLost,
                $locationName,
                $registeredUser,
                $lostPet->heartbeats ?? 0,
                $this->formatLastHeartbeat($lostPet),
            ];
        }

        $this->table(
            ['Pet ID', 'Pet Name', 'Gender', 'Days Lost', 'Location', 'Registered', 'Heartbeats', 'Last Heartbeat'],
            $rows
        );

        return self::SUCCESS;
    }

    protected function formatLastHeartbeat(LostPet $lostPet): string
    {
        $lastHeartbeatAt = $lostPet->lastHeartbeatAt();

        if ($lastHeartbeatAt === null) {
            return 'N/A';
        }

        return sprintf('%s (%dd)', $lastHeartbeatAt->format('Y-m-d'), $lostPet->daysSinceLastHeartbeat());
    }

    protected function formatLocation($location): string
    {
        if (! $location) {
            return 'N/A';
        }

        $parts = array_filter([
            $location->city,
            $location->state,
        ]);

        return implode(', ', $parts) ?: 'N/A';
    }

    protected function formatGender(?string $gender): string
    {
        return match ($gender) {
            'M' => 'Male',
            'F' => 'Female',
            'U' => 'Unknown',
            default => $gender ?? 'N/A',
        };
    }
}
