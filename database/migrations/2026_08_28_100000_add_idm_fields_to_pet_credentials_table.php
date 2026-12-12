<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('plan', 16)->default('legacy')->after('status');
            $table->char('exposure', 1)->default('P')->after('privacy_level');
            $table->boolean('direct_access')->default(false)->after('exposure');
            $table->foreignId('order_id')->nullable()->after('paid_at')->constrained()->nullOnDelete();

            $table->index('expires_at');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('pet_credentials', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['order_id']);
            $table->dropIndex(['expires_at']);
            $table->dropIndex(['status']);
            $table->dropColumn(['user_id', 'plan', 'exposure', 'direct_access', 'order_id']);
        });
    }
};
