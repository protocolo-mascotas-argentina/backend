<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Posible avistaje</title>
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
        .chip-photo { background-color: #e0e7ff; color: #3730a3; }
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
        <h1>👀 Vieron una mascota parecida a {{ $lostPet->pet_name ?: 'la tuya' }}</h1>
    </div>

    <div class="content">
        <p>Hola {{ $lostPet->contact?->name ?: '' }},</p>

        <p>
            El motor de Misión Mascota cruzó tu publicación con
            {{ $sightings->count() === 1 ? 'un avistaje reciente' : $sightings->count().' avistajes recientes' }}
            de una mascota que se parece a la que buscás. Los avistajes pierden valor con las horas:
            <strong>revisalos cuanto antes</strong>.
        </p>

        @foreach ($sightings as $sighting)
            <table class="sighting" role="presentation">
                <tr>
                    @if ($sighting->seenPet?->getThumbnailURL())
                        <td style="width: 96px;">
                            <img src="{{ $sighting->seenPet->getThumbnailURL() }}" alt="Mascota avistada">
                        </td>
                    @endif
                    <td>
                        <span class="chip">{{ $sighting->match }}% de coincidencia</span>
                        @if ($sighting->isPhotoEscalated() && $sighting->photo_score !== null)
                            <span class="chip chip-photo">📸 fotos {{ round($sighting->photo_score * 100) }}%</span>
                        @endif
                        <p style="margin: 8px 0 4px;">
                            Vista {{ $sighting->seenPet?->seen_at?->diffForHumans() }}
                            @if ($sighting->seenPet?->location?->zone)
                                en <strong>{{ $sighting->seenPet->location->zone }}</strong>
                            @endif
                            · a {{ $sighting->distance }} km de donde se perdió.
                        </p>
                        @if ($sighting->isPhotoEscalated())
                            <p class="note" style="margin: 0 0 4px;">Las fotos se parecen mucho, aunque algunos datos difieren.</p>
                        @endif
                        <a href="{{ route('pet.sightseeings.show', $sighting->id) }}">Ver este avistaje</a>
                    </td>
                </tr>
            </table>
        @endforeach

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">
                {{ $sightings->count() === 1 ? 'Ver el avistaje' : 'Ver los avistajes' }}
            </a>
        </p>

        <p class="note" style="text-align: center;">
            Es una comparación automática: puede no ser tu mascota. Si te parece que sí, contanos en la
            página del avistaje y salí a buscar por la zona.
        </p>
    </div>

    <div style="padding: 0 30px 30px;">
        <x-emails.community-cta />
        <x-emails.donate-cta />
    </div>

    <div class="footer">
        Misión Mascota — plataforma solidaria para reunir mascotas perdidas con sus familias.
    </div>
</div>
</body>
</html>
