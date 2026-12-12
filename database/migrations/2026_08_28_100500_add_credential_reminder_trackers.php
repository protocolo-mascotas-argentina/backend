<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->json('reminders_sent')->nullable()->after('internal_notes');
        });

        Schema::table('reunited_pets', function (Blueprint $table) {
            $table->timestamp('credential_invited_at')->nullable()->after('found_id');
        });
    }

    public function down(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->dropColumn('reminders_sent');
        });

        Schema::table('reunited_pets', function (Blueprint $table) {
            $table->dropColumn('credential_invited_at');
        });
    }
};
