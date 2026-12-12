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
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->timestamp('form_started_at')->nullable()->after('user_agent');
            $table->unsignedInteger('fill_seconds')->nullable()->after('form_started_at');
            $table->json('step_seconds')->nullable()->after('fill_seconds');

            $table->index(['type', 'created_at'], 'form_submissions_type_created_at_index');

            // The dashboard asks for the oldest measured form on every load.
            $table->index('form_started_at', 'form_submissions_form_started_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropIndex('form_submissions_type_created_at_index');
            $table->dropIndex('form_submissions_form_started_at_index');
            $table->dropColumn(['form_started_at', 'fill_seconds', 'step_seconds']);
        });
    }
};
