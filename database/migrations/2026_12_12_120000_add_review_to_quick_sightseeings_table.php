<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sightings sent from the phone app wait for a moderator before anyone
     * but staff sees them: pending, then approved or rejected. Null for the
     * rest, which never went through the window.
     */
    public function up(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->string('review_status', 16)->nullable()->after('app_case_id');
            $table->timestamp('reviewed_at')->nullable()->after('review_status');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            $table->string('review_reason', 32)->nullable()->after('reviewed_by');

            $table->index(['review_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->dropIndex(['review_status', 'created_at']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['review_status', 'reviewed_at', 'review_reason']);
        });
    }
};
