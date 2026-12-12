<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Completá el aviso de {{ $petName }}</title>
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
        .content ul { margin: 0 0 16px; padding-left: 20px; }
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
        <h1>{{ $lastCall ? 'Falta un paso para que comparen a '.$petName : 'Completá el aviso de '.$petName }}</h1>
    </div>

    <div class="content">
        <p>Hola {{ $user?->name }},</p>

        @if($lastCall)
            <p>
                El aviso de <strong>{{ $petName }}</strong> está publicado, pero sin estos datos el buscador no puede
                compararlo con los casos cercanos:
            </p>
        @else
            <p>
                El aviso de <strong>{{ $petName }}</strong> ya está publicado. Con unos toques más, el buscador lo compara
                con muchos más casos. Te falta:
            </p>
        @endif

        <ul>
            @foreach($missing as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">Completar el aviso</a>
        </p>

        <p class="note">Se completa en un minuto, tocando opciones.</p>
    </div>

    <div class="footer">
        Misión Mascota — para que cada mascota vuelva a casa.
    </div>
</div>
</body>
</html>
