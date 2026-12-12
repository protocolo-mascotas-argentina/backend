<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outreach_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('outreach_plan_id');
            $table->unsignedBigInteger('social_group_id');
            $table->char('status', 1)->index()->default('P');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('published_by')->nullable();
            $table->unsignedBigInteger('added_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['outreach_plan_id', 'social_group_id']);
            $table->foreign('outreach_plan_id')->references('id')->on('outreach_plans')->cascadeOnDelete();
            $table->foreign('social_group_id')->references('id')->on('social_groups')->cascadeOnDelete();
            $table->foreign('published_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('added_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outreach_targets');
    }
};
