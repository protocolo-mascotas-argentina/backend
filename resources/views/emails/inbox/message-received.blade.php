<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenés un mensaje nuevo</title>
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
        .cta {
            display: inline-block;
            padding: 14px 28px;
            border-radius: 8px;
            background-color: #ea580c;
            color: #ffffff !important;
            text-decoration: none;
            font-weight: 600;
        }
        .note { font-size: 13px; color: #6b7280; }
        .footer { padding: 20px 30px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Tenés un mensaje nuevo</h1>
    </div>

    <div class="content">
        <p>Hola {{ $recipientName }},</p>

        <p>
            <strong>{{ $senderName }}</strong> te escribió en tu bandeja de Misión Mascota{{ $about ? ' por '.$about : '' }}.
        </p>

        <p style="text-align: center; margin: 28px 0;">
            <a href="{{ $threadUrl }}" class="cta">Ver mensaje</a>
        </p>

        <p class="note">
            Por tu seguridad, nunca transfieras dinero ni pagues una “recompensa” antes de ver a la mascota en persona.
            Si algo te parece sospechoso, reportá el mensaje desde la bandeja.
        </p>

        <p class="note">
            Mientras no leas este mensaje no te vamos a mandar otro aviso por la misma conversación.
            Podés desactivar estos emails desde la configuración de avisos de tu perfil.
        </p>
    </div>

    <div class="footer">
        Misión Mascota — plataforma solidaria para reunir mascotas perdidas con sus familias.
    </div>
</div>
</body>
</html>
