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
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->unsignedInteger('contribution_amount')->default(0)->after('paid_until');
            $table->string('contribution_tier', 20)->nullable()->after('contribution_amount');
            $table->json('contribution_features')->nullable()->after('contribution_tier');
            $table->unsignedSmallInteger('post_days')->default(15)->after('contribution_features');
            $table->unsignedSmallInteger('boost_days')->default(0)->after('post_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropColumn([
                'contribution_amount',
                'contribution_tier',
                'contribution_features',
                'post_days',
                'boost_days',
            ]);
        });
    }
};
