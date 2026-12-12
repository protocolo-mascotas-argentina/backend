<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journey_steps', function (Blueprint $table) {
            $table->json('action_config')->nullable()->after('action_key');
        });
    }

    public function down(): void
    {
        Schema::table('journey_steps', function (Blueprint $table) {
            $table->dropColumn('action_config');
        });
    }
};
