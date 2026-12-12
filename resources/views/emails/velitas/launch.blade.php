<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encendé una velita por {{ $petName }}</title>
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
        .header { background-color: #0b1d3a; padding: 28px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .flame { font-size: 40px; line-height: 1; margin-bottom: 8px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .button-primary {
            display: inline-block;
            background-color: #d97706;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
        }
        .note { font-size: 13px; color: #6b7280; }
        .footer { padding: 20px 30px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="flame">🕯️</div>
        <h1>Encendé una velita por {{ $petName }}</h1>
    </div>

    <div class="content">
        <p>Hola {{ $user?->name }},</p>

        <p>
            Sabemos que entrar seguido a revisar un aviso no siempre es fácil. Por eso sumamos algo simple: desde la
            publicación de <strong>{{ $petName }}</strong> podés encender una velita.
        </p>

        <p>
            Cada velita dura dos días. Mientras está encendida, la comunidad ve que la búsqueda sigue viva, el aviso vuelve
            a acercarse al principio del muro y, si le toca, se renueva solo.
        </p>

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">Encender una velita</a>
        </p>

        <p class="note">
            Cada persona que gestiona el aviso puede sumar una velita por día. Cuando se apaga la última, te avisamos.
        </p>
    </div>

    <div class="footer">
        Misión Mascota — para que cada mascota vuelva a casa.
    </div>
</div>
</body>
</html>
