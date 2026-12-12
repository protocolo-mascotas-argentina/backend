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
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_bounced_at')->nullable()->after('email_verified_at');
            $table->string('email_bounce_type')->nullable()->after('email_bounced_at');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->timestamp('email_bounced_at')->nullable()->after('email');
            $table->string('email_bounce_type')->nullable()->after('email_bounced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_bounced_at', 'email_bounce_type']);
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['email_bounced_at', 'email_bounce_type']);
        });
    }
};
