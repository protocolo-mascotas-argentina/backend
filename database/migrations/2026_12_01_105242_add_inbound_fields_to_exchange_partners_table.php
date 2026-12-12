<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a partner pushing found cases needs: whether its cases go live without
 * review, when its developer accepted the publishing terms, and where to tell
 * it about a coincidence our moderators verified (its endpoint and the key it
 * issued to us, encrypted).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchange_partners', function (Blueprint $table) {
            $table->boolean('auto_publish')->default(false)->after('abilities');
            $table->timestamp('write_terms_accepted_at')->nullable()->after('terms_accepted_at');
            $table->string('outbound_base_url')->nullable()->after('auto_publish');
            $table->text('outbound_key')->nullable()->after('outbound_base_url');
        });
    }

    public function down(): void
    {
        Schema::table('exchange_partners', function (Blueprint $table) {
            $table->dropColumn(['auto_publish', 'write_terms_accepted_at', 'outbound_base_url', 'outbound_key']);
        });
    }
};
