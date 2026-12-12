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
        Schema::create('locations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title');
            $table->string('country', 60);
            $table->string('state', 60);
            $table->string('city', 50);
            $table->string('zone', 50);
            $table->string('postal_code', 10);
            $table->string('street');
            $table->string('number', 10)->nullable();
            $table->string('floor', 4)->nullable();
            $table->string('apt', 50)->nullable();
            $table->string('extra')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('notes')->nullable();

            $table->decimal('lat', 10, 8)
                ->nullable()
                ->comment('latitude');

            $table->decimal('lng', 11, 8)
                ->nullable()
                ->comment('longitude');

            $table->string('formatted_address')->nullable();
            $table->string('accuracy')->nullable();
            $table->longText('geocoding_response')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
