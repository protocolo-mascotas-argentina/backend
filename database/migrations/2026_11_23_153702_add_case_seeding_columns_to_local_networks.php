<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_networks', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->after('area_label')->constrained('zones')->nullOnDelete();
            $table->string('origin', 10)->default('admin')->after('status');
        });

        Schema::table('local_network_members', function (Blueprint $table) {
            $table->string('referral_code', 16)->nullable()->unique()->after('status');
            $table->foreignId('referred_by_member_id')->nullable()->after('referral_code')
                ->constrained('local_network_members')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('local_network_invites_opted_out_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('local_network_invites_opted_out_at');
        });

        Schema::table('local_network_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_member_id');
            $table->dropUnique(['referral_code']);
            $table->dropColumn('referral_code');
        });

        Schema::table('local_networks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
            $table->dropColumn('origin');
        });
    }
};
