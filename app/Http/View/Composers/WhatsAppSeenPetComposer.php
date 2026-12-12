<?php

namespace App\Http\View\Composers;

use App\Utils\WhatsApp\WhatsAppLinkGenerator;
use Illuminate\View\View;

class WhatsAppSeenPetComposer
{
    private string $whatsAppLink = '';

    /**
     * Create a new composer.
     *
     * @return void
     */
    public function __construct(WhatsAppLinkGenerator $whatsAppLinkGenerator)
    {
        $this->whatsAppLink = $whatsAppLinkGenerator->generateLink((string) config('biz.whatsapp_support_phone'), 'Estoy con una mascota extraviada en la calle, necesito consultar su base de datos para ver si encontramos a su familia.');
    }

    /**
     * Bind data to the view.
     *
     * @return void
     */
    public function compose(View $view)
    {
        $view->with([
            'whatsAppLink' => $this->whatsAppLink,
        ]);
    }
}
