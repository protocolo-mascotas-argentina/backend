<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_search_schedules', function (Blueprint $table): void {
            $table->foreignId('billed_user_id')->nullable()->after('enabled')->constrained('users')->nullOnDelete();
            $table->timestamp('paused_for_credits_at')->nullable()->after('billed_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('web_search_schedules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('billed_user_id');
            $table->dropColumn('paused_for_credits_at');
        });
    }
};
