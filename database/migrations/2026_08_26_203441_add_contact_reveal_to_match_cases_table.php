<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A coincidence now hands both families each other's contact details the moment
 * it opens. These columns say when that happened, whether a moderator took it
 * back, and whether somebody reported the exchange.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_cases', function (Blueprint $table): void {
            $table->dateTime('contacts_revealed_at')->nullable()->after('whatsapp_group_sent_at');
            $table->dateTime('contacts_hidden_at')->nullable()->after('contacts_revealed_at');
            $table->unsignedBigInteger('contacts_hidden_by_user_id')->nullable()->after('contacts_hidden_at');
            $table->dateTime('abuse_reported_at')->nullable()->after('contacts_hidden_by_user_id');

            $table->foreign('contacts_hidden_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('match_cases', function (Blueprint $table): void {
            $table->dropForeign(['contacts_hidden_by_user_id']);
            $table->dropColumn([
                'contacts_revealed_at',
                'contacts_hidden_at',
                'contacts_hidden_by_user_id',
                'abuse_reported_at',
            ]);
        });
    }
};
