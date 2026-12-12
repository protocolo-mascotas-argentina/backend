<?php

namespace App\Actions\Calcos;

use App\Models\CalcoPackage;
use App\Models\User;
use App\Services\Calcos\CalcoAccess;
use App\Services\Calcos\CalcoPackageBuilder;
use App\Settings\CalcoSettings;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Hands a person a new package of the calco models they are approved for,
 * built from each model's current master. It counts toward the monthly cap
 * whatever happens to it later, and records which terms were accepted from
 * where.
 */
class GenerateCalcoPackage
{
    public function __construct(
        private CalcoAccess $access,
        private CalcoPackageBuilder $builder,
        private CalcoSettings $settings,
    ) {}

    /**
     * @param  array<int, int>  $modelIds
     *
     * @throws DomainException when the person can't have this package now
     */
    public function handle(User $user, array $modelIds, ?string $ip): CalcoPackage
    {
        if ($this->access->isBlocked($user)) {
            throw new DomainException('Tu cuenta no puede descargar los archivos para imprenta.');
        }

        $models = $this->access->approvedModels($user)->whereIn('id', $modelIds)->load('currentVersion');

        if ($models->isEmpty() || $models->count() !== count(array_unique($modelIds))) {
            throw new DomainException('Solo podés incluir modelos con acceso aprobado.');
        }

        if ($this->access->packagesLeftThisMonth($user) < 1) {
            throw new DomainException("Ya generaste {$this->settings->monthlyPackages} paquetes este mes. Vas a poder generar otro el mes que viene.");
        }

        $package = DB::transaction(function () use ($user, $models, $ip): CalcoPackage {
            $package = CalcoPackage::query()->create([
                'user_id' => $user->id,
                'holder_label' => $this->holderLabel($user),
                'terms_version' => CalcoPackage::TERMS_VERSION,
                'terms_ip' => $ip,
                'expires_at' => now()->addDays($this->settings->packageDays),
            ]);
            $package->versions()->attach($models->pluck('currentVersion.id')->all());

            try {
                $this->builder->build($package);
            } catch (Throwable $exception) {
                Storage::disk(CalcoPackage::DISK)->deleteDirectory(CalcoPackage::directoryFor($package->id));

                throw $exception;
            }

            return $package;
        });

        activity()
            ->causedBy($user)
            ->performedOn($package)
            ->withProperties(['type' => 'info', 'code' => $package->code(), 'sha256' => $package->sha256])
            ->log('generó un paquete de archivos de calcos');

        return $package;
    }

    /**
     * Initials and the city of the request that granted access: enough for a
     * print shop to see the package matches its customer, nothing more.
     */
    private function holderLabel(User $user): string
    {
        $initials = Str::of((string) $user->name)
            ->squish()
            ->explode(' ')
            ->filter()
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)).'.')
            ->implode(' ');

        $city = $user->calcoAccessRequests()->granting()->latest('reviewed_at')->value('city');

        return collect([$initials ?: '—', $city])->filter()->implode(', ');
    }
}
