<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usage statistics from the phone app (mm-mobile docs/stats.md): one report
 * per stats ID and day, the cases that first reached a phone that day, the
 * full set a phone held each week (both as salted 8-byte hashes), and weekly
 * aggregates kept after raw rows pass 13 months.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_stat_reports', function (Blueprint $table) {
            $table->id();
            $table->string('stats_id', 22);
            $table->date('day');
            $table->string('week', 8);
            $table->string('version', 20);
            $table->string('os', 10);
            $table->boolean('pwa');
            $table->string('notif', 10);
            $table->string('province', 60)->nullable();
            $table->string('cell', 4)->nullable();
            $table->string('geo_source', 8)->nullable();
            $table->unsignedInteger('syncs_qr');
            $table->unsignedInteger('syncs_rtc');
            $table->unsignedInteger('syncs_file');
            $table->unsignedInteger('syncs_link');
            $table->unsignedInteger('peers');
            $table->unsignedInteger('contacts');
            $table->boolean('att');
            $table->boolean('met');
            $table->boolean('pub');
            $table->unsignedInteger('held');
            $table->json('held_by');
            $table->unsignedInteger('created');
            $table->unsignedInteger('received');
            $table->unsignedInteger('sent');
            $table->unsignedInteger('reunited');
            $table->unsignedInteger('closed');
            $table->unsignedInteger('imported');
            $table->unsignedInteger('votes');
            $table->unsignedInteger('knocks_out');
            $table->unsignedInteger('knocks_in');
            $table->unsignedInteger('followed');
            $table->boolean('volunteer');
            $table->unsignedInteger('family');
            $table->unsignedInteger('keeper');
            $table->unsignedInteger('matches');
            $table->boolean('first');
            $table->boolean('suspect');
            $table->timestamp('created_at')->nullable();

            $table->unique(['stats_id', 'day']);
            $table->index(['day', 'suspect']);
            $table->index(['week', 'province']);
        });

        Schema::create('app_stat_arrivals', function (Blueprint $table) {
            $table->id();
            $table->string('salt_id', 8);
            $table->string('case_hash', 11);
            $table->date('day');
            $table->string('week', 8);
            $table->string('src', 4);
            $table->char('kind', 1);
            $table->string('how', 6);
            $table->string('stats_id', 22);
            $table->string('province', 60)->nullable();
            $table->string('cell', 4)->nullable();
            $table->boolean('suspect');

            $table->unique(['stats_id', 'case_hash', 'salt_id']);
            $table->index(['salt_id', 'case_hash', 'day']);
            $table->index(['week', 'province']);
            $table->index('day');
        });

        Schema::create('app_stat_holdings', function (Blueprint $table) {
            $table->id();
            $table->string('salt_id', 8);
            $table->string('case_hash', 11);
            $table->string('week', 8);
            $table->string('src', 4);
            $table->char('kind', 1);
            $table->string('stats_id', 22);
            $table->string('province', 60)->nullable();
            $table->string('cell', 4)->nullable();
            $table->boolean('suspect');

            $table->unique(['stats_id', 'week', 'case_hash']);
            $table->index(['week', 'salt_id', 'case_hash']);
        });

        Schema::create('app_stat_weekly', function (Blueprint $table) {
            $table->id();
            $table->string('week', 8);
            $table->string('province', 60)->default('');
            $table->string('metric', 30);
            $table->unsignedBigInteger('value');

            $table->unique(['week', 'province', 'metric']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_stat_weekly');
        Schema::dropIfExists('app_stat_holdings');
        Schema::dropIfExists('app_stat_arrivals');
        Schema::dropIfExists('app_stat_reports');
    }
};
