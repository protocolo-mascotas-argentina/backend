<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Serves app:check-links-validity, which walks the links no moderator has
     * reviewed by id. Without it MySQL scans the primary key end to end.
     */
    public function up(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->index(['reviewed_at', 'deleted_at', 'status', 'id'], 'links_review_queue_index');
        });
    }

    public function down(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->dropIndex('links_review_queue_index');
        });
    }
};
