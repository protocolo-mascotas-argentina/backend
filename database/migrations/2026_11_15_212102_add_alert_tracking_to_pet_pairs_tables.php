<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A pair alerts once, the first time it qualifies, instead of only when its row
 * is first created. Existing rows are marked as already notified so the first
 * scan after deploy does not replay old matches; recent sightings are left open
 * because they may still be worth an urgent alert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_comparisons', function (Blueprint $table) {
            $table->timestamp('notified_at')->nullable()->after('votes_balance');
            $table->string('alert_reason', 20)->nullable()->after('notified_at');
            $table->decimal('photo_score', 5, 4)->nullable()->after('alert_reason');
        });

        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->timestamp('notified_at')->nullable()->after('votes_balance');
            $table->string('alert_reason', 20)->nullable()->after('notified_at');
            $table->decimal('photo_score', 5, 4)->nullable()->after('alert_reason');
            $table->timestamp('emailed_at')->nullable()->after('photo_score');
        });

        DB::table('pet_comparisons')->update(['notified_at' => DB::raw('created_at')]);

        DB::table('pet_sightseeings')
            ->whereIn('seen_pet_id', DB::table('seen_pets')
                ->select('id')
                ->where(fn ($query) => $query
                    ->whereNull('seen_at')
                    ->orWhere('seen_at', '<', now()->subHours(72))))
            ->update(['notified_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->dropColumn(['notified_at', 'alert_reason', 'photo_score', 'emailed_at']);
        });

        Schema::table('pet_comparisons', function (Blueprint $table) {
            $table->dropColumn(['notified_at', 'alert_reason', 'photo_score']);
        });
    }
};
