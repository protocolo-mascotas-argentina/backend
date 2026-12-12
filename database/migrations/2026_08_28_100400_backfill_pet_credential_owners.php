<?php

use App\Models\PetCredential;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Credentials never stored their owner: the processor set a user_id on a
     * column that did not exist. The submission that created each card still
     * knows who filled it in.
     */
    public function up(): void
    {
        DB::table('pet_credentials')
            ->join('form_submissions', function ($join): void {
                $join->on('form_submissions.reportable_id', '=', 'pet_credentials.id')
                    ->where('form_submissions.reportable_type', '=', PetCredential::class);
            })
            ->whereNull('pet_credentials.user_id')
            ->whereNotNull('form_submissions.user_id')
            ->update(['pet_credentials.user_id' => DB::raw('form_submissions.user_id')]);
    }

    public function down(): void
    {
        // Ownership is recoverable from the submissions, nothing to undo.
    }
};
