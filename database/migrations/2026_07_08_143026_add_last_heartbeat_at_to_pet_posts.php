<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = ['lost_pets', 'found_pets'];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->timestamp('last_heartbeat_at')->nullable()->after('heartbeats');
            });

            $this->backfill($tableName);
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('last_heartbeat_at');
            });
        }
    }

    /**
     * Never-renewed posts only ever signalled at creation time; renewed ones
     * approximate their last signal with the most recent write.
     */
    private function backfill(string $tableName): void
    {
        DB::table($tableName)
            ->where('heartbeats', '=', 0)
            ->update(['last_heartbeat_at' => DB::raw('created_at')]);

        DB::table($tableName)
            ->where('heartbeats', '>', 0)
            ->update(['last_heartbeat_at' => DB::raw('updated_at')]);
    }
};
