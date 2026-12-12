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
        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->dropIndex(['lost_pet_id', 'seen_pet_id']);
            $table->unique(['lost_pet_id', 'seen_pet_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->dropUnique(['lost_pet_id', 'seen_pet_id']);
            $table->index(['lost_pet_id', 'seen_pet_id']);
        });
    }
};
