<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_group_candidates', function (Blueprint $table) {
            $table->unsignedBigInteger('social_group_search_id')->nullable()->after('query');

            $table->foreign('social_group_search_id')->references('id')->on('social_group_searches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('social_group_candidates', function (Blueprint $table) {
            $table->dropForeign(['social_group_search_id']);
            $table->dropColumn('social_group_search_id');
        });
    }
};
