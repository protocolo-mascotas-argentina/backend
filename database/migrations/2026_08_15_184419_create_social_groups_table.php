<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->char('platform', 1)->index()->default('F');
            $table->string('url', 1024);
            $table->char('url_hash', 64)->unique();
            $table->text('description')->nullable();
            $table->char('species', 1)->index()->default('A');
            $table->unsignedTinyInteger('rating')->nullable()->index();
            $table->unsignedInteger('members_count')->nullable();

            $table->string('area_label')->nullable();
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lng', 10, 7)->nullable();
            $table->unsignedInteger('radius_km')->default(25);

            $table->char('status', 1)->index()->default('A');
            $table->text('notes')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('rated_by')->nullable();
            $table->timestamp('rated_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('rated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_groups');
    }
};
