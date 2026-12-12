<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_drafts', function (Blueprint $table) {
            $table->timestamp('verify_reminded_at')->nullable()->after('completion_last_call_at');
            $table->timestamp('hidden_unverified_at')->nullable()->after('verify_reminded_at');
            $table->timestamp('broadcast_held_at')->nullable()->after('hidden_unverified_at');
        });
    }

    public function down(): void
    {
        Schema::table('post_drafts', function (Blueprint $table) {
            $table->dropColumn(['verify_reminded_at', 'hidden_unverified_at', 'broadcast_held_at']);
        });
    }
};
