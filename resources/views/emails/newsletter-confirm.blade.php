<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmá tu suscripción</title>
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
        .security {
            border: 1px solid #fde68a;
            background-color: #fffbeb;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 24px 0;
            font-size: 14px;
            color: #92400e;
        }
        .muted { color: #6b7280; font-size: 13px; }
        .break { word-break: break-all; font-size: 12px; color: #6b7280; }
        .footer { padding: 28px 30px; text-align: center; background-color: #555555; }
        .footer .muted { color: #d1d5db; }
        .footer-logo { width: 160px; height: auto; margin: 0 auto 12px; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Confirmá tu suscripción</h1>
        </div>
        <div class="content">
            <p>Hola {{ $recipientName }},</p>

            <p>
                Pediste recibir el boletín <strong>{{ $audience->label() }}</strong> de Misión Mascota.
                Para activarlo necesitamos que confirmes que esta casilla es tuya.
            </p>

            <div class="details">
                <p><strong>Boletín:</strong> {{ $audience->label() }}</p>
                <p><strong>Contenido:</strong> {{ $audience->description() }}</p>
                <p><strong>Casilla:</strong> {{ $subscription->email }}</p>
            </div>

            <p style="text-align: center; margin: 32px 0 8px;">
                <a href="{{ $confirmationUrl }}" class="button-primary">Confirmar mi suscripción</a>
            </p>

            <p class="muted" style="text-align: center;">
                El enlace vence en {{ $expiresInDays }} días.
            </p>

            <p class="break">{{ $confirmationUrl }}</p>

            <div class="security">
                <p style="margin: 0 0 8px;"><strong>¿No pediste esto?</strong></p>
                <p style="margin: 0;">
                    No hagas nada. Sin tu confirmación no vamos a enviarte el boletín ni vamos a dar de
                    alta tu correo en ninguna lista.
                </p>
            </div>

            <p>
                Podés darte de baja en cualquier momento desde tu perfil o con el enlace que incluimos
                al pie de cada envío.
            </p>

            <p>Equipo de Misión Mascota</p>
        </div>
        <div style="padding: 0 30px 30px;">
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
