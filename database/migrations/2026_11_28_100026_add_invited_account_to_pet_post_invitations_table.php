<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pet_post_invitations', function (Blueprint $table) {
            $table->string('invited_email_hash', 64)->nullable()->after('token_hash');
            $table->string('invited_email_masked', 190)->nullable()->after('invited_email_hash');
            $table->foreignId('invited_user_id')->nullable()->after('invited_email_masked')->constrained('users')->nullOnDelete();

            $table->index('invited_email_hash');
        });
    }

    public function down(): void
    {
        Schema::table('pet_post_invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_user_id');
            $table->dropIndex(['invited_email_hash']);
            $table->dropColumn(['invited_email_hash', 'invited_email_masked']);
        });
    }
};
