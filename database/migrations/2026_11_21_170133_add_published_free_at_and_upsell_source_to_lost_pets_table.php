<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lost posts go live for free the moment they are processed and may buy
     * extras later. `published_free_at` keeps counting the post against the
     * owner's free allowance after it is upgraded off the free plan, and
     * `upsell_source` records where the family found the extras they bought.
     *
     * `checkout_started_at` marks a payment the family started and has not
     * settled, without touching the plan the post is on: an abandoned checkout
     * must not change what the post already has. Posts left waiting under the
     * old flow (paid plan, never paid) are carried over as started checkouts so
     * a late payment still settles.
     */
    public function up(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->timestamp('published_free_at')->nullable()->after('paid_until');
            $table->string('upsell_source', 20)->nullable()->after('published_free_at');
            $table->timestamp('checkout_started_at')->nullable()->index()->after('upsell_source');
        });

        DB::table('lost_pets')
            ->whereIn('plan', ['S', 'M'])
            ->whereNull('paid_at')
            ->update(['checkout_started_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropColumn(['published_free_at', 'upsell_source', 'checkout_started_at']);
        });
    }
};
