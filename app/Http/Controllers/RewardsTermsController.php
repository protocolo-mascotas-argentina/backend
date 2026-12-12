<?php

namespace App\Http\Controllers;

use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Http\Request;

class RewardsTermsController extends Controller
{
    public function __construct(
        private WhatsAppLinkGenerator $whatsAppLinkGenerator,
        private SEOManager $seoManager,
    ) {
        //
    }

    public function index(Request $request)
    {
        $this->seoManager->apply('📋 Programa de Recompensas', asset('/storage/site/opengraph/express.png'));

        $whatsAppLink = $this->whatsAppLinkGenerator->generateLink((string) config('biz.whatsapp_support_phone'), 'Solicito una Carga Asistida para mi mascota extraviada. Adjunto comprobante de pago.');

        return view('rewards.terms-and-conditions', ['whatsAppLink' => $whatsAppLink]);
    }
}
