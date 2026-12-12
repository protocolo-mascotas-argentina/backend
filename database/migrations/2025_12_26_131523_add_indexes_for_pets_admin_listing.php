<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add composite index for polymorphic relationship
        Schema::table('lost_pets', function (Blueprint $table) {
            if (! $this->indexExists('lost_pets', 'lost_pets_petable_index')) {
                $table->index(['petable_id', 'petable_type'], 'lost_pets_petable_index');
            }
            if (! $this->indexExists('lost_pets', 'lost_pets_status_index')) {
                $table->index('status', 'lost_pets_status_index');
            }
            if (! $this->indexExists('lost_pets', 'lost_pets_expires_at_index')) {
                $table->index('expires_at', 'lost_pets_expires_at_index');
            }
        });

        Schema::table('found_pets', function (Blueprint $table) {
            if (! $this->indexExists('found_pets', 'found_pets_petable_index')) {
                $table->index(['petable_id', 'petable_type'], 'found_pets_petable_index');
            }
            if (! $this->indexExists('found_pets', 'found_pets_status_index')) {
                $table->index('status', 'found_pets_status_index');
            }
            if (! $this->indexExists('found_pets', 'found_pets_expires_at_index')) {
                $table->index('expires_at', 'found_pets_expires_at_index');
            }
        });

        Schema::table('seen_pets', function (Blueprint $table) {
            if (! $this->indexExists('seen_pets', 'seen_pets_petable_index')) {
                $table->index(['petable_id', 'petable_type'], 'seen_pets_petable_index');
            }
            if (! $this->indexExists('seen_pets', 'seen_pets_status_index')) {
                $table->index('status', 'seen_pets_status_index');
            }
        });

        // Note: lost_pet_id on gathering_lost_pet is already indexed by its
        // foreign key constraint, so no additional index is needed here.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropIndex('lost_pets_petable_index');
            $table->dropIndex('lost_pets_status_index');
            $table->dropIndex('lost_pets_expires_at_index');
        });

        Schema::table('found_pets', function (Blueprint $table) {
            $table->dropIndex('found_pets_petable_index');
            $table->dropIndex('found_pets_status_index');
            $table->dropIndex('found_pets_expires_at_index');
        });

        Schema::table('seen_pets', function (Blueprint $table) {
            $table->dropIndex('seen_pets_petable_index');
            $table->dropIndex('seen_pets_status_index');
        });
    }

    /**
     * Check if an index exists.
     */
    private function indexExists(string $table, string $index): bool
    {
        $indexes = DB::select("SHOW INDEX FROM {$table}");

        return collect($indexes)->contains(function ($idx) use ($index) {
            return $idx->Key_name === $index;
        });
    }
};
