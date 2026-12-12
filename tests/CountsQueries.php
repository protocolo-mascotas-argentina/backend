<?php

namespace Tests;

use Closure;
use Illuminate\Support\Facades\DB;

trait CountsQueries
{
    /**
     * Run the callback and fail if it issues more than the given number of
     * queries. Budgets are set per page from a dataset with several rows per
     * list, so a query added per row blows them while a fixed extra query fits.
     *
     * On failure the queries are grouped by SQL with their counts, so the one
     * running in a loop stands out.
     */
    protected function assertQueryCountAtMost(int $budget, Closure $callback): mixed
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $result = $callback();
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $repeated = collect($queries)
            ->countBy(fn (array $query): string => preg_replace('/\bin \([\d, ]+\)/', 'in (…)', $query['query']))
            ->sortDesc()
            ->take(10)
            ->map(fn (int $times, string $sql): string => "{$times}x {$sql}")
            ->implode("\n");

        $this->assertLessThanOrEqual(
            $budget,
            count($queries),
            "Expected at most {$budget} queries, ran ".count($queries).". Most repeated:\n{$repeated}"
        );

        return $result;
    }
}
