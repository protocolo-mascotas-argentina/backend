<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contact_location', function (Blueprint $table) {
            $table->string('alias')->nullable();
            $table->bigInteger('contact_id')->unsigned();
            $table->bigInteger('location_id')->unsigned();
            $table->string('notes')->nullable();
            $table->boolean('default')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['contact_id', 'location_id']);
            $table->foreign('contact_id')->references('id')->on('contacts')->onDelete('cascade');
            $table->foreign('location_id')->references('id')->on('locations')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_location');
    }
};
