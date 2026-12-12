<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alguien dice que vio a tu mascota</title>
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
        .header { background-color: #dc2626; padding: 28px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .sighting { width: 100%; border-collapse: collapse; margin: 0 0 16px; border: 1px solid #e5e7eb; background-color: #f9fafb; }
        .sighting td { padding: 12px; vertical-align: top; font-size: 14px; }
        .sighting img { width: 96px; height: 96px; object-fit: cover; border-radius: 6px; display: block; }
        .chip { display: inline-block; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 999px; background-color: #fee2e2; color: #991b1b; margin-right: 4px; }
        .button-primary {
            display: inline-block;
            background-color: #dc2626;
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
        <h1>👀 Alguien dice que vio a {{ $lostPet->pet_name ?: 'tu mascota' }}</h1>
    </div>

    <div class="content">
        <p>Hola {{ $lostPet->contact?->name ?: '' }},</p>

        <p>
            Una persona reportó un avistaje en Misión Mascota, comparó su foto con la de tu publicación y nos dijo
            que <strong>es la mascota que vio</strong>.
        </p>

        <table class="sighting" role="presentation">
            <tr>
                @if ($sighting->seenPet?->getThumbnailURL())
                    <td style="width: 96px;">
                        <img src="{{ $sighting->seenPet->getThumbnailURL() }}" alt="Mascota avistada">
                    </td>
                @endif
                <td>
                    @if ($verdict->quickSightseeing?->is_injured)
                        <span class="chip">Está herida</span>
                    @endif
                    @if ($verdict->can_hold)
                        <span class="chip">Puede retenerla</span>
                    @elseif ($verdict->still_there?->value === 'yes')
                        <span class="chip">Sigue ahí</span>
                    @endif
                    <p style="margin: 8px 0 4px;">
                        Vista {{ $sighting->seenPet?->seen_at?->diffForHumans() }}
                        @if ($sighting->seenPet?->location?->zone)
                            en <strong>{{ $sighting->seenPet->location->zone }}</strong>
                        @endif
                        · a {{ $sighting->distance }} km de donde se perdió.
                    </p>
                    @if ($verdict->shares_contact)
                        <p style="margin: 0;">Compartió su contacto con vos: lo ves en la página del avistaje.</p>
                    @else
                        <p style="margin: 0;">Podés escribirle por mensajes desde la página del avistaje.</p>
                    @endif
                </td>
            </tr>
        </table>

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">Ver el avistaje</a>
        </p>

        <p class="note" style="text-align: center;">
            Mirá bien las fotos: puede confundirse. Si no es tu mascota, contanos en la página del avistaje.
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
