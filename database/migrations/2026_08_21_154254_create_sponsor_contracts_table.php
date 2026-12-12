<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained('sponsors')->cascadeOnDelete();
            $table->string('reference', 60)->unique();
            $table->string('package_code', 50);
            $table->string('status', 20)->default('draft');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->char('currency', 3)->nullable();
            $table->decimal('agreed_amount', 14, 2)->nullable();
            $table->text('internal_notes')->nullable();
            $table->string('overlap_reason', 500)->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_contracts');
    }
};
