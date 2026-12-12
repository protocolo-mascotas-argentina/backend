<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo comentario en {{ $petName }}</title>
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
        .header { background-color: #4f46e5; padding: 28px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .quote {
            background-color: #f9fafb;
            border-left: 4px solid #4f46e5;
            border-radius: 6px;
            padding: 16px 20px;
            margin: 8px 0 24px;
            font-size: 15px;
            color: #111827;
            white-space: pre-line;
        }
        .quote .author { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #4f46e5; }
        .quote .when { display: block; margin-top: 10px; font-size: 12px; color: #9ca3af; }
        .button-primary {
            display: inline-block;
            background-color: #4f46e5;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
        }
        .muted { color: #6b7280; font-size: 13px; }
        .footer { padding: 28px 30px; text-align: center; background-color: #555555; }
        .footer .muted { color: #d1d5db; }
        .footer a { color: #d1d5db; }
        .footer-logo { width: 160px; height: auto; margin: 0 auto 12px; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💬 Nuevo comentario en {{ $petName }}</h1>
        </div>
        <div class="content">
            <p>Hola{{ $recipientName ? ' '.$recipientName : '' }},</p>

            <p><strong>{{ $commenterName }}</strong> dejó un comentario en tu publicación de {{ $petName }}.</p>

            <div class="quote">
                <span class="author">{{ $commenterName }}</span>
                {{ $commentText }}
                @if ($commentedAt)
                    <span class="when">{{ $commentedAt }} hs</span>
                @endif
            </div>

            <p style="text-align: center; margin: 32px 0 24px;">
                <a href="{{ $postUrl }}" class="button-primary">Ver el comentario y responder</a>
            </p>

            <p class="muted">
                Puede ser alguien que vio a tu mascota o que quiere darte una mano. Respondé desde la
                publicación así queda la conversación a la vista de quien pueda ayudar.
            </p>

            <p>Equipo de Misión Mascota</p>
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
            <p class="muted">
                Podés elegir qué avisos recibir desde
                <a href="{{ $preferencesUrl }}">tus notificaciones</a>.
            </p>
        </div>
    </div>
</body>
</html>
