<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->timestamp('scanned_at')->nullable()->after('linked_by');
            $table->timestamp('delay_reported_at')->nullable()->after('scanned_at');
        });
    }

    public function down(): void
    {
        Schema::table('quick_sightseeings', function (Blueprint $table) {
            $table->dropColumn(['scanned_at', 'delay_reported_at']);
        });
    }
};
