<?php

namespace App\View\Components\Pet\V2;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ContactCta extends Component
{
    public bool $canContactFamily;

    public string $href;

    public string $label;

    public function __construct(
        public string $whatsAppLink,
        public string $whatsAppLinkExt,
        public string $postType = 'lost',
    ) {
        $this->canContactFamily = auth()->user()?->hasRole(['admin', 'moderator']) ?? false;
        $this->href = $this->canContactFamily ? $whatsAppLinkExt : $whatsAppLink;

        $contactLabel = match ($postType) {
            'found' => 'Contactar a quien la encontró por WhatsApp',
            'seen' => 'Contactar a quien la vió por WhatsApp',
            default => 'Contactar a la familia por WhatsApp',
        };
        $this->label = $this->canContactFamily ? $contactLabel : 'Escribir a Misión Mascota';
    }

    public function render(): View|Closure|string
    {
        return view('components.pet.v2.contact-cta');
    }
}
