<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetups', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title', 160);
            $table->string('summary', 280);
            $table->text('description')->nullable();
            $table->string('host_name', 120)->nullable();
            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->dateTime('ends_at');
            $table->string('modality', 20);
            $table->string('venue_name', 160)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('province', 120)->nullable();
            $table->string('maps_url', 2048)->nullable();
            $table->string('virtual_url', 2048)->nullable();
            $table->string('whatsapp_url', 2048);
            $table->unsignedInteger('capacity')->nullable();
            $table->json('audiences')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetups');
    }
};
