<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\CalcoModel;
use App\Utils\SEO\SEOManager;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class CalcosController extends Controller
{
    public function __construct(private SEOManager $seoManager) {}

    public function instrucciones(WhatsAppLinkGenerator $whatsAppLinkGenerator): View
    {
        $this->seoManager->apply(
            'Instrucciones para tus Calcos - Misión Mascota',
            asset('/storage/site/sections/calcos/cover-calcos.jpg'),
            'Ya recibiste tus calcos de Misión Mascota? Acá te contamos cómo usarlas, dónde pegarlas y cómo registrar los locales colaboradores.'
        );

        $phone = config('biz.whatsapp_support_phone');

        $whatsAppLinkRegistrar = $whatsAppLinkGenerator->generateLink(
            $phone,
            'Hola! Tengo una consulta sobre cómo registrar un local donde pegué una calco de Misión Mascota.'
        );

        $whatsAppLinkConsulta = $whatsAppLinkGenerator->generateLink(
            $phone,
            'Hola! Recibí mis calcos y tengo una consulta sobre dónde puedo pegarlas.'
        );

        $whatsAppLinkColaborar = $whatsAppLinkGenerator->generateLink(
            $phone,
            'Hola! Me gustaría colaborar extendiendo el alcance de las calcos a más zonas geográficas.'
        );

        return view('store.calcos.instrucciones', [
            'whatsAppLinkRegistrar' => $whatsAppLinkRegistrar,
            'whatsAppLinkConsulta' => $whatsAppLinkConsulta,
            'whatsAppLinkColaborar' => $whatsAppLinkColaborar,
            'hasPrintableCalcos' => CalcoModel::query()->printable()->exists(),
        ]);
    }

    public function index(WhatsAppLinkGenerator $whatsAppLinkGenerator): View
    {
        $this->seoManager->apply(
            'Calcos Adhesivas - Apoyá la búsqueda',
            asset('/storage/site/sections/calcos/cover-calcos.jpg'),
            'Calcos adhesivas de Misión Mascota para veterinarias, petshops, locales pet friendly y autos. Ayudá a difundir la búsqueda de mascotas perdidas en Argentina.'
        );

        $images = $this->getCalcosImages();

        $phone = config('biz.whatsapp_support_phone');

        $whatsAppLink = $whatsAppLinkGenerator->generateLink(
            $phone,
            'Hola! Me interesan las calcos adhesivas de Misión Mascota. Quisiera recibir información.'
        );

        $whatsAppLink5 = $whatsAppLinkGenerator->generateLink(
            $phone,
            'Hola! Quiero pedir un pack de 5 calcos adhesivas de Misión Mascota.'
        );

        $whatsAppLink10 = $whatsAppLinkGenerator->generateLink(
            $phone,
            'Hola! Quiero pedir un pack de 10 calcos adhesivas de Misión Mascota.'
        );

        $whatsAppLink15 = $whatsAppLinkGenerator->generateLink(
            $phone,
            'Hola! Quiero pedir un pack de 15 calcos adhesivas de Misión Mascota.'
        );

        return view('store.calcos.index', [
            'images' => $images,
            'whatsAppLink' => $whatsAppLink,
            'whatsAppLink5' => $whatsAppLink5,
            'whatsAppLink10' => $whatsAppLink10,
            'whatsAppLink15' => $whatsAppLink15,
            'hasPrintableCalcos' => CalcoModel::query()->printable()->exists(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function getCalcosImages(): array
    {
        $path = storage_path('app/public/site/sections/calcos');

        if (! File::isDirectory($path)) {
            return [];
        }

        $files = File::files($path);

        $images = [];
        foreach ($files as $file) {
            if (in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp'])) {
                $images[] = asset('storage/site/sections/calcos/'.$file->getFilename());
            }
        }

        return $images;
    }
}
