<?php

namespace App\Console\Commands\Background;

use App\Enums\MatchAlertReason;
use App\Models\MatchCase;
use App\Models\PetComparison;
use App\Services\MatchCase\MatchCaseGate;
use App\Settings\MatchingSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Console\Command;

/**
 * Sweeps comparisons that became "worth checking" without anybody voting on
 * the page: the balance is recalculated on a schedule, so the promotion has to
 * be rechecked on a schedule too.
 */
class PromoteWorthCheckingMatches extends Command
{
    protected $signature = 'app:promote-worth-checking-matches {--limit=200 : Comparisons to inspect in one run}';

    protected $description = 'Open a coincidence case for every comparison the community already backed';

    public function handle(MatchCaseGate $gate, MatchingSettings $settings): int
    {
        $promoted = 0;

        PetComparison::query()
            ->where(fn ($query) => $query
                ->where('match', '>=', $settings->matchThreshold)
                ->orWhere('alert_reason', MatchAlertReason::Photo->value))
            ->where('votes_balance', '>=', $gate->minimumVotesBalance())
            ->whereHas('lostPet', fn ($query) => $query->where('status', PostStatus::ACTIVE->value))
            ->whereHas('foundPet', fn ($query) => $query->where('status', PostStatus::ACTIVE->value))
            ->whereNotIn('id', MatchCase::withTrashed()->whereNotNull('pet_comparison_id')->pluck('pet_comparison_id'))
            ->orderByDesc('votes_balance')
            ->limit((int) $this->option('limit'))
            ->get()
            ->each(function (PetComparison $comparison) use ($gate, &$promoted): void {
                if ($gate->promoteIfEligible($comparison) instanceof MatchCase) {
                    $promoted++;
                    $this->line("Caso abierto para la comparativa {$comparison->id}");
                }
            });

        $this->info("Coincidencias habilitadas: {$promoted}");

        return self::SUCCESS;
    }
}
