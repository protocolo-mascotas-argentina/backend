<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a post's owner asked us not to share it with other search platforms
 * (MEIDAM-AR Intercambio). Null means shared: consent is opt-out.
 */
return new class extends Migration
{
    private const array TABLES = ['lost_pets', 'found_pets', 'seen_pets'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('exchange_opted_out_at')->nullable()->after('reunited_at');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('exchange_opted_out_at');
            });
        }
    }
};
