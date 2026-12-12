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
        Schema::table('pet_comparisons', function (Blueprint $table) {
            $table->bigInteger('votes_balance')->default(0);
        });

        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->bigInteger('votes_balance')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
