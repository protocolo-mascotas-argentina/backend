<?php

namespace App\Actions\Calcos;

use App\Models\CalcoPackage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Withdraws a package: its file is deleted at once and its code verifies as
 * revoked from then on. Revoking twice keeps the first reason.
 */
class RevokeCalcoPackage
{
    public function handle(CalcoPackage $package, User $revoker, string $reason): void
    {
        if ($package->isRevoked()) {
            return;
        }

        Storage::disk(CalcoPackage::DISK)->deleteDirectory(CalcoPackage::directoryFor($package->id));

        $package->forceFill([
            'revoked_at' => now(),
            'revoked_by' => $revoker->id,
            'revoke_reason' => $reason,
            'purged_at' => $package->purged_at ?? now(),
        ])->save();

        activity()
            ->causedBy($revoker)
            ->performedOn($package)
            ->withProperties(['type' => 'warning', 'code' => $package->code(), 'reason' => $reason])
            ->log('revocó un paquete de archivos de calcos');
    }
}
