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
            $table->char('inbox_choice', 1)->nullable();
            $table->char('inbox_status', 1)->nullable()->default('P');
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->char('inbox_choice', 1)->nullable();
            $table->char('inbox_status', 1)->nullable()->default('P');
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->char('inbox_choice', 1)->nullable();
            $table->char('inbox_status', 1)->nullable()->default('P');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropColumn('inbox_choice');
            $table->dropColumn('inbox_status');
        });
        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropColumn('inbox_choice');
            $table->dropColumn('inbox_status');
        });
        Schema::table('seen_pets', function (Blueprint $table) {
            $table->dropColumn('inbox_choice');
            $table->dropColumn('inbox_status');
        });
    }
};
