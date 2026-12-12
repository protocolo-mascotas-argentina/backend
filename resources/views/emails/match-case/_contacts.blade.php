@if ($counterpartCard?->isReachable())
    <table class="pets">
        <tr>
            <td>
                <div class="label">Datos de la otra parte</div>
                <div class="name">{{ $counterpartCard->name }}</div>
                @if ($counterpartCard->mobile)
                    <div>Teléfono: <a href="tel:{{ $counterpartCard->mobile }}">{{ $counterpartCard->mobile }}</a></div>
                @endif
                @if ($counterpartCard->email)
                    <div>Correo: <a href="mailto:{{ $counterpartCard->email }}">{{ $counterpartCard->email }}</a></div>
                @endif
                @if ($counterpartCard->whatsappUrl)
                    <div style="margin-top: 8px;">
                        <a href="{{ $counterpartCard->whatsappUrl }}">Escribir por WhatsApp</a>
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <p class="note">
        Compartimos tus datos con la otra parte también. Nunca pagues por adelantado ni hagas
        transferencias, encontrate en un lugar público y pedí pruebas concretas de que es tu mascota.
        Si algo no te cierra, reportalo desde la página del caso.
    </p>
@endif
