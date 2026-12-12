<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->index();
            $table->string('job');
            $table->string('connection', 64);
            $table->string('queue', 128)->nullable();
            $table->unsignedSmallInteger('attempt')->default(1);
            $table->string('status', 16);
            $table->timestamp('started_at', 3);
            $table->timestamp('finished_at', 3)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('peak_memory_mb')->nullable();
            $table->text('exception')->nullable();

            $table->index(['job', 'started_at']);
            $table->index(['status', 'started_at']);
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_runs');
    }
};
