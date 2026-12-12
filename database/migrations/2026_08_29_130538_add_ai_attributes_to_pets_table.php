<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table): void {
            $table->json('ai_attributes')->nullable()->after('huellar_details');
            $table->timestamp('ai_attributes_at')->nullable()->after('ai_attributes');
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table): void {
            $table->dropColumn(['ai_attributes', 'ai_attributes_at']);
        });
    }
};
