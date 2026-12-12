<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $question }}</title>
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
        .option {
            display: block;
            padding: 14px 18px;
            margin: 0 0 10px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background-color: #f9fafb;
            color: #111827 !important;
            text-decoration: none;
            font-weight: 600;
        }
        .option .hint { display: block; margin-top: 4px; font-weight: 400; font-size: 13px; color: #6b7280; }
        .note { font-size: 13px; color: #6b7280; }
        .footer { padding: 20px 30px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>{{ $question }}</h1>
    </div>

    <div class="content">
        <p>Hola {{ $checkin->recipientName() }},</p>

        <p>
            Somos el equipo de Misión Mascota. Estamos revisando los casos abiertos y queremos saber
            cómo sigue el de <strong>{{ $petName }}</strong>{{ $post?->petable_id ? ' (MMN '.$post->petable_id.')' : '' }}.
        </p>

        @if ($intro !== '')
            <p>{{ $intro }}</p>
        @endif

        <p><strong>Elegí la opción que corresponda:</strong></p>

        @foreach ($options as $option)
            <a href="{{ $checkinUrl }}?opcion={{ $option['value'] }}" class="option">
                {{ $option['label'] }}
                <span class="hint">{{ $option['hint'] }}</span>
            </a>
        @endforeach

        <p class="note" style="margin-top: 24px;">
            Al elegir una opción se abre una página donde confirmás la respuesta y podés dejarnos un comentario.
            Nada cambia hasta que confirmes.
        </p>

        <p class="note">
            Este enlace es personal: no lo compartas, te identifica como responsable de este aviso.
            @if ($checkin->expires_at)
                Vence el {{ $checkin->expires_at->format('d/m/Y') }}.
            @endif
        </p>
    </div>

    <div style="padding: 0 30px 24px;">
        <x-emails.community-cta />
        <x-emails.donate-cta />
    </div>

    <div class="footer">
        Misión Mascota — plataforma solidaria para reunir mascotas perdidas con sus familias.
    </div>
</div>
</body>
</html>
