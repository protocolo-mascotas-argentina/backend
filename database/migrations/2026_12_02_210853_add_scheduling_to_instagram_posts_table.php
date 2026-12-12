<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->timestamp('scheduled_for')->nullable()->after('status')->index();
            $table->boolean('schedule_pinned')->default(false)->after('scheduled_for');
            $table->json('gathering_ids')->nullable()->after('collaborator');
        });
    }

    public function down(): void
    {
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->dropIndex(['scheduled_for']);
            $table->dropColumn(['scheduled_for', 'schedule_pinned', 'gathering_ids']);
        });
    }
};
