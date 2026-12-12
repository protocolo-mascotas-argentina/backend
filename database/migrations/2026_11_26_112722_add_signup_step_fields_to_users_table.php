<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('signup_completed_at')->nullable()->after('anonymized_at');
            $table->timestamp('terms_accepted_at')->nullable()->after('signup_completed_at');
            $table->string('terms_version', 40)->nullable()->after('terms_accepted_at');
            $table->string('terms_accepted_ip', 45)->nullable()->after('terms_version');
        });

        DB::table('users')->update(['signup_completed_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['signup_completed_at', 'terms_accepted_at', 'terms_version', 'terms_accepted_ip']);
        });
    }
};
