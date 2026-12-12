<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->string('holder_name', 80)->nullable()->after('can_hold_soon');
            $table->string('holder_phone', 32)->nullable()->after('holder_name');
        });
    }

    public function down(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->dropColumn(['holder_name', 'holder_phone']);
        });
    }
};
