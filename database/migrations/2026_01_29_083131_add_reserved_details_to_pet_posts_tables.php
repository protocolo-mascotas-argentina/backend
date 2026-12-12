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
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->text('reserved_details')->nullable()->after('storytelling');
        });

        Schema::table('found_pets', function (Blueprint $table) {
            $table->text('reserved_details')->nullable()->after('storytelling');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropColumn('reserved_details');
        });

        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropColumn('reserved_details');
        });
    }
};
