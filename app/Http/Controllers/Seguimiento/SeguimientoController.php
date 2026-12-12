<?php

namespace App\Http\Controllers\Seguimiento;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Services\Seguimiento\UpdatesAggregator;
use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SeguimientoController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    public function index(Request $request, ?int $petId = null): View
    {
        $this->applySeo($petId);

        $directFollowMmn = $petId;
        $autoFollow = [];
        $appInstallName = $this->resolveInstallAppName($request->user()?->id);

        if ($user = $request->user()) {
            $aggregator = new UpdatesAggregator($user);
            $petIds = $this->ownedPetIds($user->id);

            foreach ($petIds as $ownedPetId) {
                $pet = Pet::query()
                    ->with(['lostPet', 'foundPet', 'seenPet'])
                    ->find($ownedPetId);

                if (! $pet || ! $pet->getPostModel()) {
                    continue;
                }

                $autoFollow[] = $aggregator->summary($pet);
            }
        }

        $announcements = Announcement::query()
            ->where(function ($query) {
                $query->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>', now());
            })
            ->where('created_at', '>=', now()->subWeeks(2))
            ->latest('created_at')
            ->limit(3)
            ->get();

        return view('seguimiento.app', [
            'autoFollow' => $autoFollow,
            'announcements' => $announcements,
            'buildHash' => $this->buildHash(),
            'directFollowMmn' => $directFollowMmn,
            'appInstallName' => $appInstallName,
        ]);
    }

    private function applySeo(?int $petId): void
    {
        if ($petId) {
            $this->seoManager->apply(
                "Seguimiento de mascota MMN {$petId}",
                asset('/storage/site/opengraph/seguimiento-coincidencias.png'),
                "Seguí el caso MMN {$petId} para recibir novedades de estado, mensajes y coincidencias en Misión Mascota."
            );

            return;
        }

        $this->seoManager->apply(
            'Seguimiento de mascotas en Misión Mascota',
            asset('/storage/site/opengraph/seguimiento-coincidencias.png'),
            'Seguí casos de mascotas perdidas, encontradas y avistadas para recibir novedades y actualizaciones en tiempo real.'
        );
    }

    /**
     * @return array<int, int>
     */
    private function ownedPetIds(int $userId): array
    {
        $lost = LostPet::query()->where('user_id', $userId)->pluck('petable_id')->all();
        $found = FoundPet::query()->where('user_id', $userId)->pluck('petable_id')->all();
        $seen = SeenPet::query()->where('user_id', $userId)->pluck('petable_id')->all();

        return collect(array_merge($lost, $found, $seen))
            ->filter()
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->take(20)
            ->values()
            ->all();
    }

    public function sw(): Response
    {
        $path = resource_path('seguimiento/sw.js');
        $content = is_file($path) ? (string) file_get_contents($path) : '';

        return response($content, 200, [
            'Content-Type' => 'application/javascript',
            'Service-Worker-Allowed' => '/seguimiento/',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function manifest(Request $request): Response
    {
        $path = resource_path('seguimiento/manifest.webmanifest');
        $content = is_file($path) ? (string) file_get_contents($path) : '{}';
        $manifest = json_decode($content, true);

        if (! is_array($manifest)) {
            $manifest = [];
        }

        $installName = $this->resolveInstallAppName($request->user()?->id);
        $manifest['name'] = $installName;
        $manifest['short_name'] = $installName;

        return response(json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}', 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            'Vary' => 'Cookie',
        ]);
    }

    private function resolveInstallAppName(?int $userId): string
    {
        $defaultInstallName = 'MM Seguimiento';

        if (! $userId) {
            return $defaultInstallName;
        }

        $firstLostPetName = LostPet::query()
            ->where('user_id', $userId)
            ->orderBy('created_at')
            ->value('pet_name');

        if (! is_string($firstLostPetName) || trim($firstLostPetName) === '') {
            return $defaultInstallName;
        }

        return 'MM '.trim($firstLostPetName);
    }

    private function buildHash(): string
    {
        $manifest = public_path('build/manifest.json');
        if (file_exists($manifest)) {
            return (string) filemtime($manifest);
        }

        return (string) filemtime(resource_path('seguimiento/sw.js'));
    }
}
