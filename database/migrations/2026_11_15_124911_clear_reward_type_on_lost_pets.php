<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * `reward_type` only means something on found posts: it is how the finder
     * wants to be thanked. Old lost forms filled it too, so clear it there.
     */
    public function up(): void
    {
        DB::table('lost_pets')->whereNotNull('reward_type')->update(['reward_type' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
