<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The first correction inside the free window is on us; this records the
     * moment it was spent so the second one is priced normally.
     */
    public function up(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->timestamp('free_correction_used_at')->nullable()->after('reminders_sent');
        });
    }

    public function down(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->dropColumn('free_correction_used_at');
        });
    }
};
