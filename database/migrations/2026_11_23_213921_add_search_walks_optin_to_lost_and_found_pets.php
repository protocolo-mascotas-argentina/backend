<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['lost_pets', 'found_pets'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('search_walks_opted_in_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['lost_pets', 'found_pets'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('search_walks_opted_in_at');
            });
        }
    }
};
