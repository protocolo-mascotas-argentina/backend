<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('category', 50);
            $table->string('description', 500)->nullable();
            $table->string('website_url', 2048)->nullable();
            $table->string('whatsapp_url', 2048)->nullable();
            $table->string('contact_name', 120);
            $table->string('contact_email', 254);
            $table->string('contact_phone', 40)->nullable();
            $table->string('verification_status', 20)->default('pending');
            $table->string('status', 20)->default('draft');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('suspension_reason', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsors');
    }
};
