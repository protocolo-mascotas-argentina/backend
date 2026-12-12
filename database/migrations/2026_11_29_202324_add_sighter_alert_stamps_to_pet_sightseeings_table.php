<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->timestamp('sighter_notified_at')->nullable()->after('notified_at');
            $table->timestamp('sighter_emailed_at')->nullable()->after('sighter_notified_at');
        });
    }

    public function down(): void
    {
        Schema::table('pet_sightseeings', function (Blueprint $table) {
            $table->dropColumn(['sighter_notified_at', 'sighter_emailed_at']);
        });
    }
};
