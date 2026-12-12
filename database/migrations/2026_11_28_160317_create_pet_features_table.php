<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pet_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pet_id')->constrained('pets')->cascadeOnDelete();
            $table->string('region', 10);
            $table->string('side', 10)->nullable();
            $table->string('text', 160);
            $table->string('source', 10);
            $table->string('status', 12);
            $table->unsignedTinyInteger('confidence')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->string('model', 80)->nullable();
            $table->unsignedSmallInteger('dimensions')->nullable();
            $table->binary('vector')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['pet_id', 'status']);
        });

        Schema::table('pets', function (Blueprint $table) {
            $table->string('features_fingerprint', 64)->nullable();
            $table->timestamp('features_extracted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['features_fingerprint', 'features_extracted_at']);
        });

        Schema::dropIfExists('pet_features');
    }
};
