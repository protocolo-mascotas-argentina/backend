<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A sighting sent from the phone app remembers which phone case it is, so
     * the same case sent twice is kept once.
     */
    public function up(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->char('app_author_key', 43)->nullable()->after('user_id');
            $table->char('app_case_id', 26)->nullable()->after('app_author_key');

            $table->unique(['app_author_key', 'app_case_id']);
        });
    }

    public function down(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->dropUnique(['app_author_key', 'app_case_id']);
            $table->dropColumn(['app_author_key', 'app_case_id']);
        });
    }
};
