<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['lost_pets', 'found_pets', 'seen_pets'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('web_search_frequency')->default('daily')->after('web_search_enabled');
            });
        }
    }

    public function down(): void
    {
        foreach (['lost_pets', 'found_pets', 'seen_pets'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('web_search_frequency');
            });
        }
    }
};
