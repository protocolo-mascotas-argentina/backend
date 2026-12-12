<x-emails.onboarding.step :number="$number" title="Sumate a nuestra comunidad: buscamos en equipo">
    <p style="margin:0 0 10px;">
        En nuestros grupos privados hay vecinos, rescatistas y familias que ayudan a difundir cada caso, avisan si ven algo y acompañan en la búsqueda. Mientras más ojos, más chances.
    </p>
    @if ($whatsappGroupUrl || $telegramInviteUrl)
        <p style="margin:0 0 4px;">
            @if ($whatsappGroupUrl)
                <a href="{{ $whatsappGroupUrl }}" style="display:inline-block;margin:0 6px 8px 0;padding:9px 16px;background-color:#25D366;color:#ffffff;border-radius:6px;font-size:14px;font-weight:700;text-decoration:none;">Unirme al grupo de WhatsApp</a>
            @endif
            @if ($telegramInviteUrl)
                <a href="{{ $telegramInviteUrl }}" style="display:inline-block;margin:0 6px 8px 0;padding:9px 16px;background-color:#229ED9;color:#ffffff;border-radius:6px;font-size:14px;font-weight:700;text-decoration:none;">Unirme a Telegram</a>
            @endif
        </p>
    @endif
    <p style="margin:0;font-size:14px;color:#6b7280;">
        En Telegram te llegan avisos automáticos de coincidencias y avistajes; en WhatsApp podés charlar con la comunidad y pedir ayuda en tu zona. Son espacios seguros, moderados y auditados por nuestro equipo.
    </p>
</x-emails.onboarding.step>
