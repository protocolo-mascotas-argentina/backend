<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A family that looked at a pair and said "no es mi mascota" settles it: the
 * pair stays listed with a badge, but it is never suggested again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_comparisons', function (Blueprint $table) {
            $table->timestamp('owner_dismissed_at')->nullable()->after('photo_score');
        });

        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->timestamp('owner_dismissed_at')->nullable()->after('emailed_at');
        });
    }

    public function down(): void
    {
        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->dropColumn('owner_dismissed_at');
        });

        Schema::table('pet_comparisons', function (Blueprint $table) {
            $table->dropColumn('owner_dismissed_at');
        });
    }
};
