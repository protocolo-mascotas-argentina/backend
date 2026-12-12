<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extras_funnel_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_pet_id')->constrained('lost_pets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stage', 20);
            $table->string('source', 20)->nullable();
            $table->boolean('post_live')->default(true);
            $table->string('payment_method', 20)->nullable();
            $table->unsignedInteger('amount')->nullable();
            $table->json('feature_keys')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['stage', 'created_at']);
            $table->index(['lost_pet_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extras_funnel_events');
    }
};
