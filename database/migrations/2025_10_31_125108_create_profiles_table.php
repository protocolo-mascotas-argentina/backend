<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Identity
            $table->string('name');
            $table->string('lastname');
            $table->string('bio', 1000)->nullable();

            // Trust & engagement
            $table->string('role')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->unsignedInteger('reputation')->default(0);

            // Social & visibility
            $table->string('location')->nullable();
            $table->json('social_links')->nullable();
            $table->boolean('is_public')->default(true);

            // Metadata
            $table->timestamp('joined_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
