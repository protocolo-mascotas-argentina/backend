<?php

namespace App\View\Components\Store;

use App\Models\CalcoModel;
use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\Support\Facades\File;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * A quiet calcos offer for the screen a person lands on right after posting a
 * lost or found pet, or telling us about a reunion. The copy speaks to that
 * moment and never ties the purchase to their own case's odds.
 */
class CalcosOffer extends Component
{
    public const LOST = 'perdido';

    public const FOUND = 'encontrado';

    public const REUNITED = 'reencuentro';

    private const THUMBNAIL = 'site/sections/calcos/ad-calcos-main.jpg';

    public string $heading;

    public string $text;

    public string $whatsAppLink;

    public ?string $thumbnailUrl;

    /**
     * Only after a reunion, when the family is most likely to want to give
     * back, do we point to the print files too.
     */
    public bool $showPrintLink;

    public function __construct(public string $context, WhatsAppLinkGenerator $whatsAppLinkGenerator)
    {
        [$this->heading, $this->text, $message] = match ($context) {
            self::LOST => [
                'Calcos para tu barrio',
                'Pegadas en veterinarias, petshops y comercios, las calcos de Misión Mascota muestran a los vecinos dónde se publican las mascotas perdidas y encontradas.',
                'Hola! Acabo de publicar una mascota perdida y me interesan las calcos adhesivas de Misión Mascota.',
            ],
            self::FOUND => [
                'Gracias por ayudar. ¿Sumás calcos?',
                'Las calcos de Misión Mascota llevan el sitio a veterinarias, petshops, locales y autos, para que quien busca a su mascota sepa dónde mirar.',
                'Hola! Acabo de publicar una mascota encontrada y me interesan las calcos adhesivas de Misión Mascota.',
            ],
            self::REUNITED => [
                '¿Querés ayudar a que otras vuelvan?',
                'Pegá una calco de Misión Mascota en tu veterinaria, el petshop del barrio o el auto, para que la próxima familia sepa dónde buscar.',
                'Hola! Mi mascota volvió a casa y me interesan las calcos adhesivas de Misión Mascota.',
            ],
        };

        $this->whatsAppLink = $whatsAppLinkGenerator->generateLink(config('biz.whatsapp_support_phone'), $message);

        $this->showPrintLink = $context === self::REUNITED && CalcoModel::query()->printable()->exists();

        $this->thumbnailUrl = File::exists(storage_path('app/public/'.self::THUMBNAIL))
            ? asset('storage/'.self::THUMBNAIL)
            : null;
    }

    public function render(): View
    {
        return view('components.store.calcos-offer');
    }
}
