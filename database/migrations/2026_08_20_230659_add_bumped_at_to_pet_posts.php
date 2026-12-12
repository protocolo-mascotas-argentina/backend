<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `bumped_at` is the wall's sort key: it starts as the publication date and
 * moves forward whenever a post is renewed or receives an "apoyo solidario",
 * so revived cases climb back to the top of the feed.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $tables = ['lost_pets', 'found_pets', 'seen_pets'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $blueprint->timestamp('bumped_at')->nullable()->after('created_at');
                $blueprint->index(['status', 'bumped_at'], $table.'_status_bumped_at_index');
            });

            DB::table($table)->update(['bumped_at' => DB::raw('created_at')]);
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $blueprint->dropIndex($table.'_status_bumped_at_index');
                $blueprint->dropColumn('bumped_at');
            });
        }
    }
};
