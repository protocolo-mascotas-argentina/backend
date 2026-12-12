<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The field guide for taking calcos to the shops of a barrio: what to say,
 * where they go and where never, what we give and what we don't, and the
 * way to sign up as a difusor.
 */
class CalcoDifusionController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    public function index(Request $request, WhatsAppLinkGenerator $whatsAppLinkGenerator): View
    {
        $this->seoManager->apply(
            'Llevá las calcos a tu barrio - Misión Mascota',
            asset('/storage/site/sections/calcos/cover-calcos.jpg'),
            'Cómo ofrecer las calcos de Misión Mascota en veterinarias, petshops y comercios de tu barrio: qué decir, dónde pegarlas y qué no.'
        );

        $phone = config('biz.whatsapp_support_phone');

        return view('store.calcos.difusion', [
            'difusor' => $request->user()?->calcoDifusor()->first(),
            'venues' => $request->user()?->calcoVenues()->latest('id')->limit(20)->get() ?? collect(),
            'provinces' => array_keys(config('biz.geo.states')),
            'whatsAppLinkConsulta' => $whatsAppLinkGenerator->generateLink($phone, 'Hola! Quiero llevar calcos de Misión Mascota a un lugar y quería consultar si corresponde.'),
            'whatsAppLinkSponsor' => $whatsAppLinkGenerator->generateLink($phone, 'Hola! Un local donde pegamos una calco quiere saber cómo ser sponsor de su zona.'),
        ]);
    }
}
