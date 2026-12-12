<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journey_steps', function (Blueprint $table) {
            $table->id();
            $table->string('persona', 20)->index();
            $table->char('species', 1)->default('A')->index();
            $table->string('phase', 20)->index();
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('day_offset')->default(0);
            $table->string('title');
            $table->text('body');
            $table->string('cta_label')->nullable();
            $table->string('action_key')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journey_steps');
    }
};
