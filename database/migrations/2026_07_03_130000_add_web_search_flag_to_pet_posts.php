<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_pets', function (Blueprint $table): void {
            $table->boolean('web_search_enabled')->default(false)->after('web_searched_at');
        });

        Schema::table('found_pets', function (Blueprint $table): void {
            $table->timestamp('web_searched_at')->nullable()->after('search_reminder_sent_at');
            $table->boolean('web_search_enabled')->default(false)->after('web_searched_at');
        });

        Schema::table('seen_pets', function (Blueprint $table): void {
            $table->timestamp('web_searched_at')->nullable()->after('bg_paid_at');
            $table->boolean('web_search_enabled')->default(false)->after('web_searched_at');
        });
    }

    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table): void {
            $table->dropColumn('web_search_enabled');
        });

        Schema::table('found_pets', function (Blueprint $table): void {
            $table->dropColumn(['web_search_enabled', 'web_searched_at']);
        });

        Schema::table('seen_pets', function (Blueprint $table): void {
            $table->dropColumn(['web_search_enabled', 'web_searched_at']);
        });
    }
};
