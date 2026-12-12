<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calco_packages', function (Blueprint $table) {
            $table->timestamp('followup_sent_at')->nullable()->after('revoke_reason');
            $table->timestamp('followup_answered_at')->nullable()->after('followup_sent_at');
            $table->string('print_outcome', 20)->nullable()->after('followup_answered_at');
            $table->unsignedInteger('printed_quantity')->nullable()->after('print_outcome');
            $table->text('placed_at')->nullable()->after('printed_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('calco_packages', function (Blueprint $table) {
            $table->dropColumn(['followup_sent_at', 'followup_answered_at', 'print_outcome', 'printed_quantity', 'placed_at']);
        });
    }
};
