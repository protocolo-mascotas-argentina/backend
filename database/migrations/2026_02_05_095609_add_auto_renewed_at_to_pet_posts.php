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
            $table->timestamp('auto_renewed_at')->nullable()->after('expiry_reminder_sent_at');
        });

        Schema::table('found_pets', function (Blueprint $table) {
            $table->timestamp('auto_renewed_at')->nullable()->after('expiry_reminder_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropColumn('auto_renewed_at');
        });

        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropColumn('auto_renewed_at');
        });
    }
};
