<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CredentialLandingController extends Controller
{
    /**
     * Social preview for the IDM landing. Create it at
     * storage/app/public/site/opengraph/idm.png (1200x630).
     */
    private const OPENGRAPH_IMAGE = '/storage/site/opengraph/idm.png';

    public function __construct(
        private SEOManager $seoManager,
    ) {
        // ...
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $this->applySeo();

        return view('credential.landing', [
            'credentials' => $user?->petCredentials()->latest()->get() ?? collect(),
        ]);
    }

    /**
     * The landing is the only IDM page meant to be found in a search: the form
     * is a conversion step and every issued document is deliberately noindex.
     */
    private function applySeo(): void
    {
        // SEOTools appends the site name, so the title must not carry it too.
        $title = 'IDM · Identificación de Mascota (DNI extraoficial)';
        $description = 'Emití el IDM de tu perro o gato: ficha con QR para que quien lo encuentre te avise al instante, '
            .'credencial imprimible con su número, microchip y señas, y el aviso de extravío listo en un clic. '
            .'Documento extraoficial de Misión Mascota, válido en toda la Argentina.';

        $this->seoManager->apply($title, asset(self::OPENGRAPH_IMAGE), $description);

        \SEO::metatags()->setKeywords([
            'idm mascota',
            'dni de mascota',
            'identificación de mascota',
            'credencial para perros',
            'credencial para gatos',
            'chapita identificatoria con qr',
            'microchip mascota argentina',
            'mascota perdida argentina',
            'misión mascota',
        ]);

        \SEO::metatags()->addMeta('robots', 'index,follow,max-image-preview:large');

        \SEO::opengraph()->setType('website');
        \SEO::opengraph()->setTitle($title);
        \SEO::opengraph()->setDescription($description);

        \SEO::twitter()->setType('summary_large_image');
        \SEO::twitter()->setTitle($title);
        \SEO::twitter()->setDescription($description);

        \SEO::jsonLdMulti()->setType('Service');
        \SEO::jsonLdMulti()->setTitle('IDM · Identificación de Mascota');
        \SEO::jsonLdMulti()->setDescription($description);
        \SEO::jsonLdMulti()->addValue('serviceType', 'Pet identification document');
        \SEO::jsonLdMulti()->addValue('provider', [
            '@type' => 'Organization',
            'name' => 'Misión Mascota',
            'url' => url('/'),
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Argentina',
            ],
        ]);
        \SEO::jsonLdMulti()->addValue('offers', [
            '@type' => 'Offer',
            'name' => 'IDM',
            'price' => '0',
            'priceCurrency' => 'ARS',
            'url' => route('credential.landing'),
            'availability' => 'https://schema.org/InStock',
        ]);
    }
}
