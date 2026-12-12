<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $forNewHolder ? 'Quedaste a cargo de un aviso' : 'Tu aviso pasó a otra cuenta' }}</title>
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
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .details { width: 100%; border-collapse: collapse; margin: 8px 0 24px; font-size: 14px; }
        .details td { padding: 10px 14px; border: 1px solid #e5e7eb; vertical-align: top; }
        .details td.label { width: 32%; background-color: #f9fafb; font-weight: 600; color: #111827; }
        .button-primary {
            display: inline-block;
            background-color: #0369a1;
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
        <h1>{{ $forNewHolder ? 'Quedaste a cargo de un aviso' : 'Tu aviso pasó a otra cuenta' }}</h1>
    </div>

    <div class="content">
        <p>Hola {{ $user->name }},</p>

        @if ($forNewHolder)
            <p>
                El equipo de Misión Mascota pasó el aviso de <strong>{{ $petName }}</strong> a tu cuenta.
                Desde ahora podés editarlo, responder los mensajes y seguir la búsqueda.
            </p>
        @else
            <p>
                El equipo de Misión Mascota pasó el aviso de <strong>{{ $petName }}</strong> a la cuenta de {{ $newHolderName }}.
            </p>

            @if ($keptInFamily)
                <p>Seguís en la familia del aviso, así que podés seguir ayudando con la búsqueda.</p>
            @else
                <p>Ya no gestionás el aviso. Si creés que es un error, respondé este correo y lo revisamos.</p>
            @endif
        @endif

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">Ver el aviso</a>
        </p>
    </div>

    <div class="footer">
        Misión Mascota — para que cada mascota vuelva a casa.
    </div>
</div>
</body>
</html>
