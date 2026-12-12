<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tu código para publicar</title>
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
        .header { background-color: #312e81; padding: 28px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .code {
            font-size: 36px;
            font-weight: 700;
            letter-spacing: 8px;
            text-align: center;
            color: #111827;
            background-color: #eef2ff;
            border-radius: 8px;
            padding: 16px 0;
            margin: 8px 0 24px;
        }
        .button-primary {
            display: inline-block;
            background-color: #4f46e5;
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
        <h1>Publicá el caso de {{ $petName }}</h1>
    </div>

    <div class="content">
        <p>Escribí este código en la app para publicar el caso en misionmascota.org:</p>

        <div class="code">{{ $code }}</div>

        <p class="note">Vence en {{ $minutes }} minutos. Hasta que lo confirmes, el caso no se publica.</p>

        <p>¿Abriste este correo en otro lugar? También podés publicarlo desde acá:</p>

        <p style="text-align: center; margin: 24px 0 8px;">
            <a href="{{ $verificationUrl }}" class="button-primary">Publicar el caso</a>
        </p>

        <p class="note">
            Al publicarlo aceptás los <a href="{{ route('terms') }}">términos</a> y la
            <a href="{{ route('privacy') }}">política de privacidad</a> de Misión Mascota.
            Si no pediste esto, ignorá este correo: no se publica nada.
        </p>
    </div>

    <div class="footer">
        Misión Mascota — para que cada mascota vuelva a casa.
    </div>
</div>
</body>
</html>
