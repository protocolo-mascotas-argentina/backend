{{-- Invitación a las caminatas solidarias y a las calcos de difusión, justo
     antes del pedido de donación. Estilos inline porque los clientes de correo
     ignoran las hojas de estilo. `walks` se apaga en los correos que ya
     dedican un paso propio a las caminatas. --}}
@props(['walks' => true])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"
       style="margin:24px 0 0;border-top:1px solid #e5e7eb;">
    <tr>
        <td style="padding:16px 0 0;font-family:Arial,Helvetica,sans-serif;color:#4b5563;">
            <p style="margin:0 0 12px;font-size:11px;letter-spacing:0.08em;text-transform:uppercase;color:#6b7280;">
                {{ __('community_cta.label') }}
            </p>

            @if ($walks)
                <p style="margin:0 0 4px;font-size:15px;font-weight:bold;color:#111827;">{{ __('community_cta.walks.title') }}</p>
                <p style="margin:0 0 10px;font-size:14px;line-height:1.5;color:#374151;">{{ __('community_cta.walks.body') }}</p>
                <a href="{{ route('search-walks.index') }}" target="_blank"
                   style="display:inline-block;margin:0 0 16px;border:1px solid #9ca3af;border-radius:6px;padding:8px 14px;font-size:13px;font-weight:bold;color:#111827;text-decoration:none;">
                    {{ __('community_cta.walks.cta') }}
                </a>
            @endif

            <p style="margin:0 0 4px;font-size:15px;font-weight:bold;color:#111827;">{{ __('community_cta.calcos.title') }}</p>
            <p style="margin:0 0 10px;font-size:14px;line-height:1.5;color:#374151;">{{ __('community_cta.calcos.body') }}</p>
            <a href="{{ route('store.calcos.difusion') }}" target="_blank"
               style="display:inline-block;border:1px solid #9ca3af;border-radius:6px;padding:8px 14px;font-size:13px;font-weight:bold;color:#111827;text-decoration:none;">
                {{ __('community_cta.calcos.cta') }}
            </a>
        </td>
    </tr>
</table>
