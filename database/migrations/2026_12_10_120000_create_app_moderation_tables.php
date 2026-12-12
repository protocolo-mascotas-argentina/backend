<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reports phones send about cases they received, and the removals
     * (tombstones) staff issue, which every phone obeys once it sees them.
     */
    public function up(): void
    {
        Schema::create('app_moderation_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reporter_key', 43)->index();
            $table->string('case_id', 32)->index();
            $table->unsignedInteger('case_version');
            $table->string('author_key', 43)->index();
            $table->string('reason', 20);
            $table->text('note')->nullable();
            $table->json('document')->nullable(); // the case as the reporter saw it; emptied after review + 30 days
            $table->json('photos')->nullable(); // [{path, digest}] on the media-private disk; same
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('resolved_at')->nullable()->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolution', 20)->nullable();
            $table->timestamp('purged_at')->nullable();
            $table->timestamps();

            $table->unique(['reporter_key', 'case_id']);
        });

        Schema::create('app_moderation_tombstones', function (Blueprint $table) {
            $table->id();
            $table->char('kind', 1); // c case, p photo, a author
            $table->string('target', 64);
            $table->string('author_key', 43)->nullable()->index();
            $table->string('reason', 20);
            $table->unsignedBigInteger('issued_ms');
            $table->unsignedBigInteger('until_ms')->index();
            $table->string('op_key', 43);
            $table->string('signature', 86);
            $table->unsignedBigInteger('cert_from_ms');
            $table->unsignedBigInteger('cert_until_ms');
            $table->string('cert_signature', 86);
            $table->foreignId('report_id')->nullable()->constrained('app_moderation_reports')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kind', 'target']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_moderation_tombstones');
        Schema::dropIfExists('app_moderation_reports');
    }
};
