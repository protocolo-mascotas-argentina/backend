<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The signup step is gone: accounts that stopped there are let through.
     * Their terms fields stay empty, since they never accepted them.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('signup_completed_at')
            ->update(['signup_completed_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        //
    }
};
