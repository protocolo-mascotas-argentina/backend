<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_intakes', function (Blueprint $table) {
            $table->text('about')->nullable()->after('business_contact');
        });
    }

    public function down(): void
    {
        Schema::table('user_intakes', function (Blueprint $table) {
            $table->dropColumn('about');
        });
    }
};
