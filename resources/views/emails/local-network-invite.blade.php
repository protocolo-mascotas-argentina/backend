<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invitación a una Red Local</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f3f4f6;
            line-height: 1.6;
            color: #374151;
        }
        .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; }
        .header { background-color: #555555; padding: 32px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .content ul { margin: 0 0 16px; padding-left: 20px; }
        .content li { margin-bottom: 4px; }
        .details {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 8px 0 24px;
            font-size: 14px;
        }
        .details p { margin: 0 0 6px; }
        .button-primary {
            display: inline-block;
            background-color: #16a34a;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
        }
        .button-secondary {
            display: inline-block;
            color: #6b7280 !important;
            text-decoration: underline;
            padding: 12px 8px;
            font-size: 14px;
        }
        .security {
            border: 1px solid #fde68a;
            background-color: #fffbeb;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 24px 0;
            font-size: 14px;
            color: #92400e;
        }
        .security a { color: #92400e; font-weight: 600; }
        .muted { color: #6b7280; font-size: 13px; }
        .footer { padding: 28px 30px; text-align: center; background-color: #555555; }
        .footer .muted { color: #d1d5db; }
        .footer-logo { width: 160px; height: auto; margin: 0 auto 12px; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Red Local — Misión Mascota</h1>
        </div>
        <div class="content">
            <p>Hola,</p>

            <p>Queremos invitarte a participar de una <strong>Red Local de Misión Mascota</strong>.</p>

            <p>
                Las Redes Locales son pequeños grupos de familias, personas de tránsito y colaboradores
                de una misma zona que deciden ayudarse de manera solidaria y organizada.
            </p>

            <p>Pueden servir para coordinar acciones como:</p>
            <ul>
                <li>participar de rastrillajes (caminatas solidarias de búsqueda conjunta);</li>
                <li>imprimir, repartir o colocar carteles;</li>
                <li>compartir información útil de la zona;</li>
                <li>consultar comercios o cámaras cercanas;</li>
                <li>acompañar a otras familias;</li>
                <li>colaborar con casos próximos cuando sea posible.</li>
            </ul>

            <p>Esta invitación no significa que ya hayas sido incorporado a ningún grupo.</p>

            <p>
                La participación es completamente voluntaria. Podés aceptar, rechazar o simplemente
                ignorar la invitación. Tu decisión no afectará tu caso ni el uso de Misión Mascota.
            </p>

            <p>
                Si manifestás interés, primero vas a poder conocer el propósito de esta Red Local, su
                zona aproximada, las formas de colaboración previstas y la información limitada de las
                personas que también estén interesadas. Recién después podrás confirmar si querés participar.
            </p>

            <p>
                Las Redes Locales son supervisadas y moderadas por el equipo de <strong>Misión Mascota</strong>.
                Esto nos permite acompañar su formación, cuidar la convivencia, atender reportes y actuar
                ante cualquier conducta inapropiada.
            </p>

            <p>
                Tu información personal no será compartida automáticamente. Tus datos de contacto,
                domicilio exacto y demás información privada seguirán protegidos. Cualquier intercambio
                de datos de contacto deberá realizarse con tu autorización.
            </p>

            <p>
                Participar tampoco implica la obligación de asistir a actividades, responder mensajes o
                colaborar en todo momento. Cada persona decide cuándo y de qué manera puede ayudar.
            </p>

            <div class="details">
                <p><strong>Red Local propuesta:</strong> {{ $invite->localNetwork->name }}</p>
                @if ($invite->localNetwork->area_label)
                    <p><strong>Zona aproximada:</strong> {{ $invite->localNetwork->area_label }}</p>
                @endif
                @if ($invite->localNetwork->description)
                    <p><strong>Motivo inicial:</strong> {{ $invite->localNetwork->description }}</p>
                @endif
                @if ($cases->isNotEmpty())
                    <p style="margin-bottom: 4px;"><strong>{{ $cases->count() === 1 ? 'Caso de la red:' : 'Casos de la red:' }}</strong></p>
                    <ul style="margin-top: 0;">
                        @foreach ($cases as $casePet)
                            <li><a href="{{ route('pet.profile', $casePet) }}">{{ $casePet->reference() }} · {{ $casePet->name ?? 'Mascota' }}</a></li>
                        @endforeach
                    </ul>
                @elseif ($invite->localNetwork->primaryLostPet)
                    <p>
                        <strong>Caso relacionado:</strong>
                        {{ $invite->localNetwork->primaryLostPet->petable?->name ?? $invite->localNetwork->primaryLostPet->token }}
                    </p>
                @endif
            </div>

            @if ($firstMission)
                <p><strong>Así se ve una misión:</strong> «{{ $firstMission->title }}». {{ $firstMission->body }}</p>
            @endif

            <p style="text-align: center; margin: 32px 0 8px;">
                <a href="{{ $inviteUrl }}" class="button-primary">Me interesa conocer la propuesta</a>
            </p>
            <p style="text-align: center; margin: 0 0 24px;">
                <a href="{{ $inviteUrl }}" class="button-secondary">No quiero participar</a>
            </p>

            <div class="security">
                <p style="margin: 0 0 8px;"><strong>Nunca confíes ciegamente en un correo.</strong></p>
                <p style="margin: 0;">
                    Si tenés dudas sobre esta invitación o no estás seguro/a de su autenticidad, no hace
                    falta que hagas clic en ningún enlace. Escribinos a nuestro
                    @if (config('biz.whatsapp_support_phone'))
                        <a href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}">WhatsApp de soporte</a>
                    @else
                        WhatsApp de soporte
                    @endif
                    y validá la invitación con nuestro equipo antes de participar.
                </p>
            </div>

            <p>
                Gracias por ser parte de una comunidad que busca ayudar de manera responsable, segura
                y solidaria.
            </p>

            <p>Equipo de Misión Mascota</p>

            <p style="font-size: 12px; color: #6b7280; text-align: center; margin-top: 24px;">
                ¿No querés recibir invitaciones a Redes Locales? <a href="{{ $optOutUrl }}">No me inviten más</a>.
            </p>
        </div>
        <div style="padding: 0 30px 30px;">
            <x-emails.community-cta />
            <x-emails.donate-cta />
        </div>

        <div class="footer">
            <a href="{{ url('/') }}">
                <img src="https://cdn.useblocks.io/28299/240511_1924_LEipKRZ.png" alt="Misión Mascota" class="footer-logo">
            </a>
            <p class="muted">Misión Mascota — Red de reunificación de mascotas</p>
        </div>
    </div>
</body>
</html>
