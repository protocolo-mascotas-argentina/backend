<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_daily', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('surface', 16);
            $table->string('route', 120);
            $table->char('status_class', 3);
            $table->unsignedInteger('requests');
            $table->unsignedInteger('p50_ms');
            $table->unsignedInteger('p95_ms');
            $table->unsignedInteger('max_ms');
            $table->unsignedInteger('callers');

            $table->unique(['day', 'surface', 'route', 'status_class']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_daily');
    }
};
