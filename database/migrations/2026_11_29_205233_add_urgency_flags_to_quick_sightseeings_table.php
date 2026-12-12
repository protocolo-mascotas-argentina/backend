<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->boolean('is_injured')->default(false)->after('gender');
            $table->boolean('can_hold_soon')->default(false)->after('is_injured');
        });
    }

    public function down(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->dropColumn(['is_injured', 'can_hold_soon']);
        });
    }
};
