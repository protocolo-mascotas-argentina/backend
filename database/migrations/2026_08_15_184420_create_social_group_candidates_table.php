<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_group_candidates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->char('platform', 1)->index()->default('F');
            $table->string('url', 1024);
            $table->char('url_hash', 64)->unique();
            $table->text('description')->nullable();
            $table->char('species', 1)->default('A');

            $table->string('area_label')->nullable();
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lng', 10, 7)->nullable();
            $table->unsignedInteger('radius_km')->nullable();

            $table->unsignedTinyInteger('confidence')->default(0);
            $table->string('query')->nullable();
            $table->char('status', 1)->index()->default('P');

            $table->unsignedBigInteger('social_group_id')->nullable();
            $table->unsignedBigInteger('discovered_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->foreign('social_group_id')->references('id')->on('social_groups')->nullOnDelete();
            $table->foreign('discovered_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_group_candidates');
    }
};
