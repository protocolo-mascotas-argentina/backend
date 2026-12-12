<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('page_hits', function (Blueprint $table) {
            $table->index(['identifier', 'hit_at'], 'page_hits_identifier_hit_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('page_hits', function (Blueprint $table) {
            $table->dropIndex('page_hits_identifier_hit_at_index');
        });
    }
};
