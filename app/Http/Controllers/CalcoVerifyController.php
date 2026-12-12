<?php

namespace App\Http\Controllers;

use App\Models\CalcoPackage;
use App\Utils\SEO\SEOManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * The public check a print shop runs on a calco package: is the code ours,
 * still standing, and which masters (with their hashes) did it carry. The
 * holder shows as initials and city only.
 */
class CalcoVerifyController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    public function lookup(Request $request): View|RedirectResponse
    {
        $code = trim((string) $request->query('codigo'));

        if ($code !== '') {
            return redirect()->route('calcos.verify', ['code' => $code]);
        }

        $this->seoManager->apply('Verificar un paquete de calcos - Misión Mascota');
        $this->seoManager->noIndex();

        return view('calcos.verify', ['package' => null, 'code' => null]);
    }

    public function show(string $code): Response
    {
        $this->seoManager->apply('Verificar un paquete de calcos - Misión Mascota');
        $this->seoManager->noIndex();

        $package = CalcoPackage::query()
            ->whereReference($code)
            ->with(['versions.calcoModel.currentVersion'])
            ->first();

        return response()->view('calcos.verify', ['package' => $package, 'code' => $code], $package === null ? 404 : 200);
    }
}
