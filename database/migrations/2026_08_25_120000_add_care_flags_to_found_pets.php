<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('found_pets', function (Blueprint $table) {
            $table->timestamp('adoption_flagged_at')->nullable()->after('reunited_at');
            $table->timestamp('transit_flagged_at')->nullable()->after('adoption_flagged_at');
            $table->text('transit_reason')->nullable()->after('transit_flagged_at');

            $table->index(['status', 'adoption_flagged_at']);
            $table->index(['status', 'transit_flagged_at']);
        });
    }

    public function down(): void
    {
        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropIndex(['status', 'adoption_flagged_at']);
            $table->dropIndex(['status', 'transit_flagged_at']);
            $table->dropColumn(['adoption_flagged_at', 'transit_flagged_at', 'transit_reason']);
        });
    }
};
