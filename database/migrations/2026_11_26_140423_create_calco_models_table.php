<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calco_models', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('shape', 30);
            $table->decimal('width_mm', 6, 2);
            $table->decimal('height_mm', 6, 2);
            $table->decimal('corner_radius_mm', 5, 2)->nullable();
            $table->decimal('bleed_mm', 4, 2)->default(3);
            $table->decimal('safe_zone_mm', 4, 2)->default(3);
            $table->string('material', 30);
            $table->string('adhesive', 30);
            $table->string('lamination', 30);
            $table->string('cut', 30);
            $table->string('orientation', 30);
            $table->string('color_profile', 40)->default('sRGB');
            $table->unsignedSmallInteger('min_dpi')->default(300);
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calco_models');
    }
};
