<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calco_package_version', function (Blueprint $table) {
            $table->foreignId('calco_package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('calco_model_version_id')->constrained()->restrictOnDelete();

            $table->primary(['calco_package_id', 'calco_model_version_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calco_package_version');
    }
};
