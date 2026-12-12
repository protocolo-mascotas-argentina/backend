{{-- Un solo bloque de patrocinio, al final del resumen. Estilos inline porque
     los clientes de correo ignoran las hojas de estilo. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;border-top:1px solid #e5e7eb;">
    <tr>
        <td style="padding:16px 0;font-family:Arial,Helvetica,sans-serif;color:#4b5563;">
            <p style="margin:0 0 8px 0;font-size:11px;letter-spacing:0.08em;text-transform:uppercase;color:#6b7280;">
                {{ __('sponsors.public.zone_label') }}
            </p>

            @if($sponsor->logoUrl)
                <img src="{{ $sponsor->logoUrl }}" alt="{{ $sponsor->logoAlt() }}" style="display:block;max-width:160px;height:auto;margin-bottom:8px;">
            @endif

            <p style="margin:0 0 4px 0;font-size:15px;font-weight:bold;color:#111827;">{{ $sponsor->sponsorName }}</p>
            <p style="margin:0 0 12px 0;font-size:13px;">{{ $sponsor->message }}</p>

            <a href="{{ $sponsor->ctaUrl() }}" rel="sponsored noopener noreferrer"
               style="display:inline-block;border:1px solid #9ca3af;border-radius:6px;padding:8px 14px;font-size:13px;color:#111827;text-decoration:none;">
                {{ __('sponsors.public.cta') }}
            </a>

            <p style="margin:12px 0 0 0;font-size:11px;color:#6b7280;">{{ __('sponsors.public.disclosure') }}</p>
        </td>
    </tr>
</table>
