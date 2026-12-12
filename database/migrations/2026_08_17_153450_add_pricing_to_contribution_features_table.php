<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contribution_features', function (Blueprint $table) {
            if (! Schema::hasColumn('contribution_features', 'price')) {
                $table->unsignedInteger('price')->default(0)->after('description');
            }

            $table->boolean('is_purchasable')->default(false)->after('price');
            $table->unsignedSmallInteger('duration_days')->nullable()->after('is_purchasable');
        });
    }

    public function down(): void
    {
        Schema::table('contribution_features', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter(
                ['price', 'is_purchasable', 'duration_days'],
                fn (string $column): bool => Schema::hasColumn('contribution_features', $column)
            )));
        });
    }
};
