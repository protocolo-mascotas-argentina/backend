<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calco_access_request_model', function (Blueprint $table) {
            $table->foreignId('calco_access_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('calco_model_id')->constrained()->cascadeOnDelete();
            $table->boolean('requested')->default(false);
            $table->boolean('approved')->default(false);

            $table->primary(['calco_access_request_id', 'calco_model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calco_access_request_model');
    }
};
