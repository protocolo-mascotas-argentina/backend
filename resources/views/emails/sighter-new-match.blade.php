<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Una mascota perdida se parece a la que viste</title>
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
        .pet { width: 100%; border-collapse: collapse; margin: 0 0 16px; border: 1px solid #e5e7eb; background-color: #f9fafb; }
        .pet td { padding: 12px; vertical-align: top; font-size: 14px; }
        .pet img { width: 96px; height: 96px; object-fit: cover; border-radius: 6px; display: block; }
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
        <h1>🔎 Una mascota perdida se parece a la que viste</h1>
    </div>

    <div class="content">
        <p>Hola,</p>

        <p>
            Seguimos comparando tu avistaje con cada mascota perdida que se publica, y esta se parece mucho a la que viste.
        </p>

        <table class="pet" role="presentation">
            <tr>
                @if ($sighting->lostPet?->getThumbnailURL())
                    <td style="width: 96px;">
                        <img src="{{ $sighting->lostPet->getThumbnailURL() }}" alt="Mascota perdida">
                    </td>
                @endif
                <td>
                    <p style="margin: 0 0 4px; font-weight: 600;">{{ $sighting->lostPet?->pet_name ?: 'Mascota perdida' }}</p>
                    @if ($sighting->lostPet?->lost_at)
                        <p style="margin: 0 0 4px;">Se perdió el {{ $sighting->lostPet->lost_at->translatedFormat('d M Y') }}, a {{ $sighting->distance }} km de donde la viste.</p>
                    @endif
                </td>
            </tr>
        </table>

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">Ver y contarnos si es</a>
        </p>

        <p class="note" style="text-align: center;">
            Si es, le avisamos a su familia. Podés apagar estos avisos desde tus preferencias de notificaciones.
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
