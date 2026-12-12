<div class="flex flex-col gap-1">
    <div class="font-semibold">{{ $contactCard->name }}</div>
    @if ($contactCard->mobile)
        <a href="tel:{{ $contactCard->mobile }}" class="dui-link">{{ $contactCard->mobile }}</a>
    @endif
    @if ($contactCard->email)
        <a href="mailto:{{ $contactCard->email }}" class="dui-link">{{ $contactCard->email }}</a>
    @endif
    @if ($contactCard->whatsappUrl)
        <a href="{{ $contactCard->whatsappUrl }}" target="_blank" rel="noopener" class="dui-btn dui-btn-sm dui-btn-success mt-2 self-start">Escribir por WhatsApp</a>
    @endif
    @unless ($contactCard->isReachable())
        <p class="text-sm text-base-content/70">La otra familia no dejó teléfono ni correo. Escribinos y te ayudamos.</p>
    @endunless
</div>
