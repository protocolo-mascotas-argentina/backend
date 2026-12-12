<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pet_comparisons', 'pet_sightseeings'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('rescued_at')->nullable();
                $table->foreignId('rescued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['pet_comparisons', 'pet_sightseeings'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropConstrainedForeignId('rescued_by_user_id');
                $table->dropColumn('rescued_at');
            });
        }
    }
};
