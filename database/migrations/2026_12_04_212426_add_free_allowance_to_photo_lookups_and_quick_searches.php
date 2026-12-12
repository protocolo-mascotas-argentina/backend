<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which free allowance paid for a search (`extension` = the browser
     * extension's daily credits), so the site's own allowances skip it.
     */
    public function up(): void
    {
        foreach (['photo_lookups', 'quick_searches'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('free_allowance', 20)->nullable()->after('user_id');
                $table->index(['user_id', 'free_allowance', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        foreach (['photo_lookups', 'quick_searches'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropIndex(['user_id', 'free_allowance', 'created_at']);
                $table->dropColumn('free_allowance');
            });
        }
    }
};
