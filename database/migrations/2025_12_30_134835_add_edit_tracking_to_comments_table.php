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
        Schema::table('comments', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('updated_at');
            $table->text('original_comment')->nullable()->after('comment');
            $table->unsignedInteger('edit_count')->default(0)->after('edited_at');

            // Add indexes for better query performance
            $table->index(['commentable_id', 'commentable_type', 'updated_at']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['commentable_id', 'commentable_type', 'updated_at']);
            $table->dropIndex(['user_id']);
            $table->dropColumn(['edited_at', 'original_comment', 'edit_count']);
        });
    }
};
