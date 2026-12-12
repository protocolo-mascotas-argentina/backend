<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calco_model_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calco_model_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('path');
            $table->char('sha256', 64);
            $table->unsignedInteger('width_px');
            $table->unsignedInteger('height_px');
            $table->unsignedBigInteger('bytes');
            $table->string('die_cut_path')->nullable();
            $table->char('die_cut_sha256', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['calco_model_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calco_model_versions');
    }
};
