<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_articles', function (Blueprint $table) {
            $table->boolean('free_pickup')->default(false)->after('whatsapp_message');
        });
    }

    public function down(): void
    {
        Schema::table('shop_articles', function (Blueprint $table) {
            $table->dropColumn('free_pickup');
        });
    }
};
