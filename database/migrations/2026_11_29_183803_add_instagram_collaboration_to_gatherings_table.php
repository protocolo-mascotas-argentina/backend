<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gatherings', function (Blueprint $table) {
            $table->string('instagram_handle', 30)->nullable()->after('instagram_url');
            $table->timestamp('instagram_handle_checked_at')->nullable()->after('instagram_handle');
            $table->boolean('instagram_handle_found')->nullable()->after('instagram_handle_checked_at');
            $table->timestamp('instagram_collab_opted_in_at')->nullable()->after('instagram_handle_found');
            $table->foreignId('instagram_collab_opted_in_by')->nullable()->after('instagram_collab_opted_in_at')->constrained('users')->nullOnDelete();
            $table->decimal('instagram_center_lat', 10, 7)->nullable()->after('instagram_collab_opted_in_by');
            $table->decimal('instagram_center_lng', 10, 7)->nullable()->after('instagram_center_lat');
            $table->unsignedSmallInteger('instagram_radius_km')->nullable()->after('instagram_center_lng');
            $table->timestamp('instagram_paused_at')->nullable()->after('instagram_radius_km');
            $table->string('instagram_pause_reason', 30)->nullable()->after('instagram_paused_at');
        });
    }

    public function down(): void
    {
        Schema::table('gatherings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instagram_collab_opted_in_by');
            $table->dropColumn([
                'instagram_handle',
                'instagram_handle_checked_at',
                'instagram_handle_found',
                'instagram_collab_opted_in_at',
                'instagram_center_lat',
                'instagram_center_lng',
                'instagram_radius_km',
                'instagram_paused_at',
                'instagram_pause_reason',
            ]);
        });
    }
};
