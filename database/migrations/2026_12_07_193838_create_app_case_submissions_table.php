<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_case_submissions', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->string('author_key', 64);
            $table->string('case_id', 32);
            $table->char('kind', 1);
            $table->string('email');
            $table->foreignId('post_draft_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code_hash')->nullable();
            $table->timestamp('code_expires_at')->nullable();
            $table->unsignedTinyInteger('code_attempts')->default(0);
            $table->unsignedTinyInteger('resends')->default(0);
            $table->string('ip_address', 45)->nullable();
            $table->string('failure')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['author_key', 'case_id']);
            $table->index(['email', 'kind', 'verified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_case_submissions');
    }
};
