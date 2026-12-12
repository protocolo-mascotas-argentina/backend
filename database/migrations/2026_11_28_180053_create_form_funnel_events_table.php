<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_funnel_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 32);
            $table->string('form_type', 4);
            $table->string('variant', 8)->default('wizard');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('stage', 16);
            $table->string('step', 32)->default('');
            $table->string('field', 64)->default('');
            $table->timestamp('occurred_at');

            $table->unique(['event_id', 'stage', 'step', 'field']);
            $table->index(['stage', 'occurred_at']);
            $table->index(['variant', 'occurred_at']);
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_funnel_events');
    }
};
