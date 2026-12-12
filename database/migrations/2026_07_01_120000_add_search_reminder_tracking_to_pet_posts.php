<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_pets', function (Blueprint $table): void {
            $table->timestamp('search_reminder_sent_at')->nullable()->after('expiry_reminder_sent_at');
        });

        Schema::table('found_pets', function (Blueprint $table): void {
            $table->timestamp('search_reminder_sent_at')->nullable()->after('expiry_reminder_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table): void {
            $table->dropColumn('search_reminder_sent_at');
        });

        Schema::table('found_pets', function (Blueprint $table): void {
            $table->dropColumn('search_reminder_sent_at');
        });
    }
};
