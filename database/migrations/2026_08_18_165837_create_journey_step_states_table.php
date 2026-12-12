<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journey_step_states', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journey_progress_id');
            $table->unsignedBigInteger('journey_step_id');
            $table->char('status', 1)->default('P')->index();
            $table->char('source', 1)->default('M');
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['journey_progress_id', 'journey_step_id'], 'journey_step_states_progress_step_unique');
            $table->foreign('journey_progress_id', 'journey_step_states_progress_foreign')
                ->references('id')->on('journey_progresses')->cascadeOnDelete();
            $table->foreign('journey_step_id', 'journey_step_states_step_foreign')
                ->references('id')->on('journey_steps')->cascadeOnDelete();
            $table->foreign('completed_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journey_step_states');
    }
};
