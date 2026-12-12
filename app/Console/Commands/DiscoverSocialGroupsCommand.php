<?php

namespace App\Console\Commands;

use App\Jobs\DiscoverSocialGroupsJob;
use App\Models\Pet;
use App\Models\SocialGroupCandidate;
use App\Models\SocialGroupSearch;
use App\Models\User;
use App\Services\SocialGroups\PetSearchScopeResolver;
use App\Services\SocialGroups\SocialGroupSearchScope;
use App\Utils\Enums\SocialGroupSearchStatus;
use App\Utils\Enums\Species;
use Illuminate\Console\Command;

/**
 * Manual AI import of community groups for one area, mirroring the admin panel
 * tool. Findings land in the review queue, never straight in the directory.
 */
class DiscoverSocialGroupsCommand extends Command
{
    protected $signature = 'app:discover-social-groups
        {state? : Provincia, tal como figura en biz.geo.states}
        {--city= : Localidad}
        {--neighborhood= : Barrio}
        {--species= : D (perros) o C (gatos); por defecto ambas}
        {--mmn= : Tomar la zona y especie de un caso existente}
        {--instructions= : Indicaciones extra para el agente}
        {--user= : Id o email del operador al que se atribuye la búsqueda}
        {--queue : Encolar la búsqueda en vez de correrla en el momento}';

    protected $description = 'Buscar grupos comunitarios de mascotas en una zona y sumarlos a la cola de revisión';

    public function handle(PetSearchScopeResolver $resolver): int
    {
        $pet = $this->resolvePet();

        if ($this->option('mmn') !== null && ! $pet instanceof Pet) {
            $this->error('No se encontró el caso indicado en --mmn.');

            return self::FAILURE;
        }

        $scope = $pet instanceof Pet ? $resolver->forPet($pet) : $this->scopeFromArguments();

        if ($scope === null) {
            $this->error($pet instanceof Pet
                ? 'El caso no tiene una ubicación cargada.'
                : 'Indicá una provincia válida o un caso con --mmn.');

            return self::FAILURE;
        }

        $user = $this->resolveUser();

        $search = SocialGroupSearch::create([
            'state' => $scope->state,
            'city' => $scope->city,
            'neighborhood' => $scope->neighborhood,
            'species' => $scope->species,
            'instructions' => $this->option('instructions'),
            'pet_id' => $pet?->id,
            'status' => SocialGroupSearchStatus::QUEUED,
            'triggered_by' => $user?->id,
        ]);

        if ($this->option('queue')) {
            DiscoverSocialGroupsJob::dispatch($search);

            $this->info("Búsqueda #{$search->id} en {$scope->label()} encolada.");

            return self::SUCCESS;
        }

        $this->info("Buscando grupos en {$scope->label()}…");

        DiscoverSocialGroupsJob::dispatchSync($search);

        $search->refresh();

        if ($search->status === SocialGroupSearchStatus::FAILED) {
            $this->error('La búsqueda falló: '.$search->error);

            return self::FAILURE;
        }

        $candidates = $search->candidates()->get();

        if ($candidates->isEmpty()) {
            $this->warn('No se encontraron grupos nuevos.');

            return self::SUCCESS;
        }

        $this->table(
            ['Grupo', 'Plataforma', 'Confianza', 'Zona'],
            $candidates->map(fn (SocialGroupCandidate $candidate): array => [
                $candidate->name,
                $candidate->platform->label(),
                $candidate->confidence,
                $candidate->area_label,
            ])->all(),
        );

        $this->info("{$candidates->count()} grupo(s) en la cola de revisión.");

        return self::SUCCESS;
    }

    private function scopeFromArguments(): ?SocialGroupSearchScope
    {
        $state = (string) $this->argument('state');

        if (! array_key_exists($state, config('biz.geo.states'))) {
            return null;
        }

        return new SocialGroupSearchScope(
            $state,
            $this->option('city'),
            $this->option('neighborhood'),
            Species::tryFrom((string) $this->option('species')),
            $this->option('instructions'),
        );
    }

    private function resolvePet(): ?Pet
    {
        $mmn = $this->option('mmn');

        return filled($mmn) ? Pet::query()->find((int) $mmn) : null;
    }

    private function resolveUser(): ?User
    {
        $identifier = $this->option('user');

        if (filled($identifier)) {
            return User::query()
                ->where('id', $identifier)
                ->orWhere('email', $identifier)
                ->first();
        }

        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'root'))
            ->orderBy('id')
            ->first();
    }
}
