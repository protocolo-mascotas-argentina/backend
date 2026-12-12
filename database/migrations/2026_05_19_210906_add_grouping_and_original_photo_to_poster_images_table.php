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
        Schema::table('poster_images', function (Blueprint $table) {
            $table->uuid('submission_uuid')->nullable()->after('user_id');
            $table->string('case_key', 120)->nullable()->after('submission_uuid');
            $table->string('original_photo_path')->nullable()->after('vertical_path');

            $table->index(['submission_uuid', 'created_at']);
            $table->index(['case_key', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('poster_images', function (Blueprint $table) {
            $table->dropIndex(['submission_uuid', 'created_at']);
            $table->dropIndex(['case_key', 'created_at']);
            $table->dropColumn(['submission_uuid', 'case_key', 'original_photo_path']);
        });
    }
};
