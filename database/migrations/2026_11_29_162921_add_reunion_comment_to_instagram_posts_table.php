<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->timestamp('reunion_comment_queued_at')->nullable()->after('published_at');
            $table->string('reunion_comment_id')->nullable()->after('reunion_comment_queued_at');
            $table->text('reunion_comment_error')->nullable()->after('reunion_comment_id');
            $table->timestamp('reunion_commented_at')->nullable()->after('reunion_comment_error');
        });
    }

    public function down(): void
    {
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->dropColumn(['reunion_comment_queued_at', 'reunion_comment_id', 'reunion_comment_error', 'reunion_commented_at']);
        });
    }
};
