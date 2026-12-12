<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Utils\Enums\SightseeingVisibility;
use Carbon\Carbon;
use Illuminate\Console\Command;

class BackfillQuickSightseeings extends Command
{
    protected $signature = 'app:backfill-quick-sightseeings';

    protected $description = 'Create QuickSightseeing records for existing QS form submissions that lack one';

    public function handle(): int
    {
        $submissions = FormSubmission::where('type', 'QS')
            ->whereDoesntHave('quickSightseeing')
            ->get();

        if ($submissions->isEmpty()) {
            $this->info('No form submissions need backfilling.');

            return self::SUCCESS;
        }

        $this->info("Found {$submissions->count()} form submission(s) to backfill.");

        $count = 0;

        foreach ($submissions as $formSubmission) {
            $payload = $formSubmission->getPayload();

            QuickSightseeing::create([
                'seen_at' => isset($payload['seen_at']) ? Carbon::parse($payload['seen_at']) : $formSubmission->created_at,
                'description' => $payload['description'] ?? '',
                'gps_latitude' => $payload['gps_latitude'] ?? null,
                'gps_longitude' => $payload['gps_longitude'] ?? null,
                'gps_accuracy' => $payload['gps_accuracy'] ?? null,
                'manual_location' => $payload['manual_location'] ?? null,
                'species' => $payload['pet_species'] ?? 'DOG',
                'gender' => $payload['pet_gender'] ?? 'U',
                'visibility' => SightseeingVisibility::Auth,
                'form_submission_id' => $formSubmission->id,
                'user_id' => $formSubmission->user_id,
            ]);

            $count++;
        }

        $this->info("Backfilled {$count} QuickSightseeing record(s).");

        return self::SUCCESS;
    }
}
