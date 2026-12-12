<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What the push service (or the job) answered when a device refused, so
     * the panel says why instead of only counting.
     */
    public function up(): void
    {
        Schema::table('push_deliveries', function (Blueprint $table) {
            $table->string('failure_reason', 500)->nullable()->after('devices_expired');
        });
    }

    public function down(): void
    {
        Schema::table('push_deliveries', function (Blueprint $table) {
            $table->dropColumn('failure_reason');
        });
    }
};
