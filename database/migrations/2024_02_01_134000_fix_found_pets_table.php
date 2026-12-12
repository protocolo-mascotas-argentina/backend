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
        Schema::table('found_pets', function (Blueprint $table) {
            $table->string('token', 32)->unique()->after('id');
            $table->char('species')->index()->after('token');
            $table->char('gender')->index()->after('species');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
