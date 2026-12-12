<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor_rotation_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained('sponsors')->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->string('placement_code', 50);
            $table->timestamp('last_served_at')->nullable();
            $table->unsignedBigInteger('served_count')->default(0);
            $table->timestamps();

            $table->unique(['sponsor_id', 'zone_id', 'placement_code'], 'sponsor_rotation_unique');
            $table->index(['zone_id', 'placement_code', 'last_served_at'], 'sponsor_rotation_pick_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_rotation_states');
    }
};
