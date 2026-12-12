<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->string('mp_preapproval_id', 64)->nullable()->after('payment_url');
            $table->string('subscription_status', 32)->nullable()->after('mp_preapproval_id');
            $table->timestamp('subscription_next_charge_at')->nullable()->after('subscription_status');
            $table->timestamp('subscription_cancelled_at')->nullable()->after('subscription_next_charge_at');

            $table->index('mp_preapproval_id');
        });
    }

    public function down(): void
    {
        Schema::table('lost_pets', function (Blueprint $table) {
            $table->dropIndex(['mp_preapproval_id']);
            $table->dropColumn([
                'mp_preapproval_id',
                'subscription_status',
                'subscription_next_charge_at',
                'subscription_cancelled_at',
            ]);
        });
    }
};
