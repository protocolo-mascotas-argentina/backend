<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A merged breed keeps its row so the ids frozen in old submissions stay
     * valid; this points it at the breed that replaced it.
     */
    public function up(): void
    {
        Schema::table('breeds', function (Blueprint $table) {
            $table->foreignId('merged_into_id')->nullable()->after('enabled')->constrained('breeds');
        });
    }

    public function down(): void
    {
        Schema::table('breeds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merged_into_id');
        });
    }
};
