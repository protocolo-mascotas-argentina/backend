<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calco_difusores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('zone', 120);
            $table->string('city', 120);
            $table->string('province', 60);
            $table->string('phone', 30)->nullable();
            $table->boolean('needs_calcos')->default(false);
            $table->timestamps();

            $table->index(['province', 'city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calco_difusores');
    }
};
