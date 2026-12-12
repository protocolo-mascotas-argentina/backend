<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('csp_violations', function (Blueprint $table) {
            $table->id();
            $table->char('fingerprint', 40)->unique();
            $table->string('directive', 64)->index();
            $table->string('blocked_uri', 255);
            $table->string('document_path', 255);
            $table->string('source_file', 255)->nullable();
            $table->unsignedInteger('line_number')->nullable();
            $table->string('sample', 255)->nullable();
            $table->string('disposition', 16);
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('csp_violations');
    }
};
