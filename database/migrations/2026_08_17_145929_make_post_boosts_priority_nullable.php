<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The create migration meant `priority` to be optional but misspelled
 * `nullable()`, so the column shipped as NOT NULL with no default and every
 * insert that omitted it failed under strict mode. Databases created before this
 * fix need the column altered; the create migration itself is now correct.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_boosts', function (Blueprint $table) {
            $table->unsignedTinyInteger('priority')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('post_boosts')
            ->whereNull('priority')
            ->update(['priority' => 99]);

        Schema::table('post_boosts', function (Blueprint $table) {
            $table->unsignedTinyInteger('priority')->nullable(false)->change();
        });
    }
};
