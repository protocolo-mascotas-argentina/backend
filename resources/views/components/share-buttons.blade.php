<div>
{!!
    ShareButtons::page(Request::url(), $title ?? '', [
            'text' => $title ?? '',
            'rel' => 'nofollow noopener noreferrer',
        ])
        ->facebook(['title' => 'Compartir en Facebook'])
        ->twitter(['title' => 'Compartir en X (Twitter)'])
        ->whatsapp(['title' => 'Enviar por WhatsApp'])
        ->telegram(['title' => 'Enviar por Telegram'])
        ->skype(['title' => 'Enviar por Skype'])
        ->mailto(['title' => 'Enviar por Email'])
        ->copylink(['title' => 'Copiar Enlace'])
        ->render();
!!}
</div>

@push('head')
@vite(['resources/css/share-buttons.css', 'resources/js/share-buttons.js'])
<link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
@endpush
