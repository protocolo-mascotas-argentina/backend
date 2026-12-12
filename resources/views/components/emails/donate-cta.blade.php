{{-- Pedido de colaboración al pie de los correos. Estilos inline porque los
     clientes de correo ignoran las hojas de estilo, y PNG en vez de SVG porque
     Gmail y Outlook no dibujan SVG. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"
       style="margin:24px 0 0;border-top:1px solid #e5e7eb;">
    <tr>
        <td style="padding:16px 0;font-family:Arial,Helvetica,sans-serif;color:#4b5563;">
            <p style="margin:0 0 8px;font-size:11px;letter-spacing:0.08em;text-transform:uppercase;color:#6b7280;">
                {{ __('donations.label') }}
            </p>

            <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;">
                <tr>
                    <td width="40" valign="top" style="padding:0 12px 0 0;">
                        <img src="{{ asset('img/icons/cafecito_logo.png') }}" alt="Cafecito"
                             width="27" height="24" style="display:block;border:0;">
                    </td>
                    <td valign="top" style="font-family:Arial,Helvetica,sans-serif;">
                        <p style="margin:0 0 12px;font-size:14px;line-height:1.5;color:#374151;">
                            {{ $invitation->line }}
                        </p>

                        <a href="{{ $invitation->url }}" target="_blank" rel="noopener noreferrer"
                           style="display:inline-block;background-color:#f97316;border-radius:6px;padding:10px 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;">
                            {{ __('donations.cta') }}
                        </a>

                        <p style="margin:12px 0 0;font-size:11px;color:#6b7280;">
                            {{ __('donations.note') }}
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
