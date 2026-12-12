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
            $table->datetime('bg_paid_at')->nullable();

            $table->unsignedBigInteger('background_id')->nullable();
            $table->foreign('background_id')->references('id')->on('backgrounds');
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->datetime('bg_paid_at')->nullable();

            $table->unsignedBigInteger('background_id')->nullable();
            $table->foreign('background_id')->references('id')->on('backgrounds');
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->datetime('bg_paid_at')->nullable();

            $table->unsignedBigInteger('background_id')->nullable();
            $table->foreign('background_id')->references('id')->on('backgrounds');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropForeign(['background_id']);
            $table->dropColumn(['background_id', 'bg_paid_at']);
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropForeign(['background_id']);
            $table->dropColumn(['background_id', 'bg_paid_at']);
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->dropForeign(['background_id']);
            $table->dropColumn(['background_id', 'bg_paid_at']);
        });
    }
};
