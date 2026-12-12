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
        Schema::create('quick_sightseeings', function (Blueprint $table) {
            $table->id();

            // Sighting details
            $table->timestamp('seen_at')->nullable();
            $table->text('description');

            // Geolocation
            $table->decimal('gps_latitude', 10, 8)->nullable();
            $table->decimal('gps_longitude', 11, 8)->nullable();
            $table->decimal('gps_accuracy', 10, 2)->nullable();
            $table->string('manual_location', 500)->nullable();

            // Pet identification
            $table->string('species', 10); // DOG, CAT
            $table->string('gender', 1); // M, F, U

            // References
            $table->foreignId('form_submission_id')->constrained('form_submissions')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');

            // Linking to lost pets (polymorphic approach)
            $table->unsignedBigInteger('linked_post_id')->nullable();
            $table->string('linked_post_type')->nullable(); // LostPet, LostCat
            $table->timestamp('linked_at')->nullable();
            $table->foreignId('linked_by')->nullable()->constrained('users')->onDelete('set null');

            // Indexes for performance
            $table->index(['species', 'gender']);
            $table->index(['seen_at']);
            $table->index(['linked_post_type', 'linked_post_id']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quick_sightseeings');
    }
};
