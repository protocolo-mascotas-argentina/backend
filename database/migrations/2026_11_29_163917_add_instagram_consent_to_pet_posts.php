<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The family's say on our Instagram account: when they asked us not to post
 * the case (null means allowed, consent is opt-out) and when they agreed to
 * have their own account mentioned or tagged (null means no, opt-in).
 */
return new class extends Migration
{
    private const array TABLES = ['lost_pets', 'found_pets', 'seen_pets'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('instagram_opted_out_at')->nullable()->after('exchange_opted_out_at');
                $table->timestamp('instagram_mention_consented_at')->nullable()->after('instagram_opted_out_at');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['instagram_opted_out_at', 'instagram_mention_consented_at']);
            });
        }
    }
};
