<?php

namespace App\Actions;

use App\Models\Pet;
use Illuminate\Support\Facades\DB;

class RenamePet
{
    /**
     * Rename a pet, keeping its identity in sync across the Pet record and its
     * post model (Lost/Found/Seen). The originating FormSubmission payload is
     * intentionally left untouched, as it is the immutable source of truth for
     * reprocessing.
     *
     * The change is audited through the activity log, recording the old name,
     * the new name and the reason.
     */
    public function execute(Pet $pet, string $newName, ?string $reason = null): void
    {
        $newName = trim($newName);
        $oldName = $pet->name;

        DB::transaction(function () use ($pet, $newName): void {
            $pet->name = $newName;
            $pet->save();

            $post = $pet->getPostModel();

            if ($post !== null) {
                $post->pet_name = $newName;
                $post->save();
            }
        });

        activity()
            ->causedBy(auth()->user())
            ->performedOn($pet)
            ->withProperties([
                'type' => 'warn',
                'old_name' => $oldName,
                'new_name' => $newName,
                'reason' => $reason,
            ])
            ->log("renombró de '{$oldName}' a '{$newName}' motivo '{$reason}'");
    }
}
