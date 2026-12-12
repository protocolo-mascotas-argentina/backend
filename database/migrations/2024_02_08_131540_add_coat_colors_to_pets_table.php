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
        Schema::table('pets', function (Blueprint $table) {
            $table->string('coat_color_1', 7)->nullable()->after('colors');
            $table->string('coat_color_2', 7)->nullable()->after('coat_color_1');
            $table->string('coat_color_3', 7)->nullable()->after('coat_color_2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn('coat_color_1');
            $table->dropColumn('coat_color_2');
            $table->dropColumn('coat_color_3');
        });
    }
};
