<?php

namespace App\View\Components\Widgets;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class WhatsappAlert extends Component
{
    public string $title;

    public string $text;

    public string $phone;

    public string $whatsAppLink;

    public function __construct(string $title, string $text)
    {
        $this->title = $title;
        $this->text = $text;

        $this->phone = '+'.ltrim((string) config('biz.whatsapp_support_phone'), '+');
        $this->whatsAppLink = 'https://wa.me/'.ltrim($this->phone, '+');
    }

    public function render(): View
    {
        return view('components.widgets.whatsapp-alert');
    }
}
