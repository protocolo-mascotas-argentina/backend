<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gatherings helping with a found case, mirroring gathering_lost_pet.
     */
    public function up(): void
    {
        Schema::create('found_pet_gathering', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gathering_id')->constrained()->onDelete('cascade');
            $table->foreignId('found_pet_id')->constrained()->onDelete('cascade');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('status', ['active', 'completed', 'withdrawn'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();

            $table->unique(['gathering_id', 'found_pet_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('found_pet_gathering');
    }
};
