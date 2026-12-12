<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_search_runs', function (Blueprint $table): void {
            $table->string('intent')->nullable()->after('pet_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('web_search_runs', function (Blueprint $table): void {
            $table->dropIndex(['intent']);
            $table->dropColumn('intent');
        });
    }
};
