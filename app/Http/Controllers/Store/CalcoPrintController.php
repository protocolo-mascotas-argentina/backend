<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\CalcoModel;
use App\Models\CalcoModelVersion;
use App\Services\Calcos\CalcoAccess;
use App\Services\Calcos\CalcoPreview;
use App\Settings\CalcoSettings;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The public page with the printable calcos: their technical drawing, ficha
 * técnica and finish, and the way to the print files for allowed users.
 */
class CalcoPrintController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    public function index(Request $request, CalcoAccess $calcoAccess, CalcoSettings $settings): View
    {
        $this->seoManager->apply(
            'Imprimí calcos de Misión Mascota - Archivos para imprenta',
            asset('/storage/site/sections/calcos/cover-calcos.jpg'),
            'Medidas, acabado y archivo sin pérdida para que tu imprenta haga calcos de Misión Mascota idénticas al original.'
        );

        $models = CalcoModel::query()
            ->printable()
            ->with('currentVersion')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $user = $request->user();

        return view('store.calcos.imprimir', [
            'models' => $models,
            'access' => $calcoAccess->statusFor($user),
            'packages' => $user?->calcoPackages()->with('versions.calcoModel')->withCount('hits')->latest('id')->limit(10)->get() ?? collect(),
            'packagesLeft' => $user !== null ? $calcoAccess->packagesLeftThisMonth($user) : 0,
            'packageDays' => $settings->packageDays,
        ]);
    }

    public function preview(CalcoModel $calcoModel, CalcoPreview $calcoPreview): StreamedResponse
    {
        $version = $calcoModel->currentVersion;

        abort_unless($calcoModel->isPublished() && $version !== null, 404);

        return Storage::disk(CalcoModelVersion::DISK)->response($calcoPreview->path($version), null, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
