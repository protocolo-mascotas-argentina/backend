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
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->char('reward_optin', 1)->nullable();
            $table->char('reward_type', 1)->nullable();
            $table->unsignedInteger('reward_amount')->nullable();
            $table->string('reward_text')->nullable();
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->char('reward_optin', 1)->nullable();
            $table->char('reward_type', 1)->nullable();
            $table->unsignedInteger('reward_amount')->nullable();
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->char('reward_optin', 1)->nullable();
            $table->char('reward_type', 1)->nullable();
            $table->unsignedInteger('reward_amount')->nullable();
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
