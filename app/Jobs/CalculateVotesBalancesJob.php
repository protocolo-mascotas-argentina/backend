<?php

namespace App\Jobs;

use App\Models\PetComparison;
use App\Models\PetSightseeing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes the cached vote balance of every comparison and sighting.
 *
 * Runs every thirty minutes over the whole of both tables, so it reports one
 * summary line per run rather than one line per corrected row: the per-row
 * variant wrote thousands of lines an hour and buried everything else in the
 * log without telling an operator anything the counts do not.
 */
class CalculateVotesBalancesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Ids per UPDATE statement. The CASE/WHEN body grows with the number of
     * rows, so an unbounded batch can outgrow max_allowed_packet, which MySQL
     * answers by closing the connection.
     */
    private const UPDATE_CHUNK_SIZE = 500;

    public function handle(): void
    {
        $startMemory = memory_get_usage();

        $comparisonsUpdated = $this->runCalculationPetComparison();
        $sightseeingsUpdated = $this->runCalculationPetSightseeing();

        logger()->info('CalculateVotesBalancesJob finished', [
            'comparisons_updated' => $comparisonsUpdated,
            'sightseeings_updated' => $sightseeingsUpdated,
            'start_memory_kb' => round($startMemory / 1024, 2),
            'end_memory_kb' => round(memory_get_usage() / 1024, 2),
            'peak_memory_kb' => round(memory_get_peak_usage() / 1024, 2),
        ]);
    }

    /**
     * @return int the number of rows whose balance was stale
     */
    private function runCalculationPetComparison(): int
    {
        $updates = [];

        PetComparison::query()
            ->withCount(['upVoters', 'downVoters'])
            ->lazy()
            ->each(function (PetComparison $comparison) use (&$updates): void {
                $newBalance = $comparison->up_voters_count - $comparison->down_voters_count;

                if ($comparison->votes_balance !== $newBalance) {
                    $updates[$comparison->id] = $newBalance;
                }
            });

        $this->bulkUpdateBalance((new PetComparison)->getTable(), $updates);

        return count($updates);
    }

    /**
     * @return int the number of rows whose balance was stale
     */
    private function runCalculationPetSightseeing(): int
    {
        $updates = [];

        PetSightseeing::query()
            ->withCount(['upVoters', 'downVoters'])
            ->lazy()
            ->each(function (PetSightseeing $sighting) use (&$updates): void {
                $newBalance = $sighting->up_voters_count - $sighting->down_voters_count;

                if ($sighting->votes_balance !== $newBalance) {
                    $updates[$sighting->id] = $newBalance;
                }
            });

        $this->bulkUpdateBalance((new PetSightseeing)->getTable(), $updates);

        return count($updates);
    }

    /** @param array<int, int> $updates id => votes_balance */
    private function bulkUpdateBalance(string $table, array $updates): void
    {
        foreach (array_chunk($updates, self::UPDATE_CHUNK_SIZE, true) as $chunk) {
            $this->updateBalanceChunk($table, $chunk);
        }
    }

    /** @param array<int, int> $updates id => votes_balance */
    private function updateBalanceChunk(string $table, array $updates): void
    {
        $cases = [];
        $bindings = [];

        foreach ($updates as $id => $balance) {
            $cases[] = 'WHEN ? THEN ?';
            $bindings[] = $id;
            $bindings[] = $balance;
        }

        $ids = implode(',', array_fill(0, count($updates), '?'));
        $bindings = array_merge($bindings, array_keys($updates));

        DB::update(
            "UPDATE `{$table}` SET `votes_balance` = CASE `id` ".implode(' ', $cases).' END, `updated_at` = NOW() WHERE `id` IN ('.$ids.')',
            $bindings
        );
    }
}
