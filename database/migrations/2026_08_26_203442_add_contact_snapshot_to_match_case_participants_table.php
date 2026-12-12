<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The phone joins the name and email already snapshotted at open, so a case can
 * still put the two families in touch after a post or a contact is gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_case_participants', function (Blueprint $table): void {
            $table->string('mobile')->nullable()->after('email');
            $table->dateTime('contacts_seen_at')->nullable()->after('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('match_case_participants', function (Blueprint $table): void {
            $table->dropColumn(['mobile', 'contacts_seen_at']);
        });
    }
};
