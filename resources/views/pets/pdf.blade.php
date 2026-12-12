<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SE BUSCA - {{ $pet->name }}</title>
    <style @cspNonce>
        @page { size: A4; margin: 0.5cm; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; line-height: 1.2; text-align: center; }
        .container { max-width: 100%; padding: 5px; }

        /* Title */
        .title {
            font-size: 42px;
            font-weight: bold;
            color: #dc0004;
            text-transform: uppercase;
        }

        /* Pet Image */
        .pet-image {
            max-width: 100%;
            max-height: 400px;
            width: auto;
            height: auto;
            border-radius: 10px;
            border: 3px solid #000;
            display: block;
            margin: 0 auto;
        }

        /* Pet Name */
        .pet-name {
            font-size: 34px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 10px;
            margin-bottom: 5px;
            color: #222;
        }

        /* Case Number */
        .case-number {
            font-size: 20px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        /* Details Table */
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            text-align: left;
        }
        .details-table td {
            padding: 4px;
            font-size: 14px;
            vertical-align: top;
        }
        .label {
            font-weight: bold;
            color: #333;
            text-transform: uppercase;
            width: 35%;
        }
        .value {
            font-size: 16px;
            color: #222;
            font-weight: bold;
            width: 65%;
        }

        /* Footer */
        .footer {
            font-size: 11px;
            color: #777;
            margin-top: 10px;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Title -->
        <div class="title">SE BUSCA</div>

        <!-- Image -->
        @if($pet->getPostModel()?->getPicturePath())
            <img src="file://{{ $pet->getPostModel()->getPicturePath() }}" class="pet-image" alt="Imagen de {{ $pet->name }}">
        @endif

        <!-- Pet Name (Centered Below the Image) -->
        <div class="pet-name">
            {{ $pet->name ?? '(Nombre Desconocido)' }}
        </div>

    <!-- Case Number -->
    <div class="case-number">
        Caso MMN {{ str_pad($pet->id, 4, '0', STR_PAD_LEFT) }}
    </div>

    <!-- Gender (Before Description) -->
    <div class="gender">
        ({{ $pet->getGenderText() ?? 'Género no especificado' }})
    </div>

    <!-- Description (Centered & Primary Content) -->
    <div class="description" style="
        text-align: center;
        font-size: 18px;
        font-weight: bold;
        color: #333;
        margin: 15px auto;
        max-width: 90%;
        padding: 8px;
        border-top: 2px solid #ddd;
        border-bottom: 2px solid #ddd;
    ">
        {{ Str::limit($pet->description, 185) ?? '' }}
    </div>

        <!-- Pet Details (Continue Below) -->
        <table class="details-table">
            <tr>
                <td class="label">Raza:</td>
                <td class="value">{{ $pet->breed ?? 'No especificado' }}</td>
            </tr>
            <tr>
                <td class="label">Pelaje:</td>
                <td class="value">{{ $pet->formatted_coat_colors }}</td>
            </tr>
            <tr>
                <td class="label">Zona:</td>
                <td class="value">{{ $pet->getPostModel()?->location->friendly_area ?? 'No especificado' }}</td>
            </tr>
            <tr>
                <td class="label">Se perdió el:</td>
                <td class="value">
                    {{ $pet->lostPet?->lost_at?->translatedFormat('l, j \d\e F \d\e Y') ?? 'No disponible' }}
                </td>
            </tr>
            <tr>
                <td class="label">Collar:</td>
                <td class="value">
                    {{ $pet->publicCollarSummary() ? Str::limit($pet->publicCollarSummary(), 40) : 'No especificado' }}
                </td>
            </tr>
        </table>

        <table class="contact-table">
            <!-- Contact Details -->
            <tr>
                <td class="label">Teléfono de Contacto:</td>
                <td class="value">{{ $pet->getPostModel()?->contact->mobile ?? 'No disponible' }}</td>
            </tr>
        </table>

        <!-- Footer Wrapper -->
        <div class="footer-wrapper" style="width: 100%; position: relative; margin-top: 20px;">

            <!-- Footer Table (3x3 Layout) -->
            <table class="footer" style="width: 100%; border-collapse: collapse;">
                <tr>
                    <!-- Left Empty Square -->
                    <td style="width: 30%; text-align: center; background: #f3f4f6;">
                        <img src="{{ public_path('storage/site/thumb-300x300.jpg') }}"
                             style="width: 100px; height: auto;"
                             alt="Misión Mascota Logo">
                    </td>

                    <!-- Centered Text -->
                    <td style="width: 40%; text-align: center; font-size: 12px; color: #777; background: #f3f4f6;">
                        <p>Actualizaciones y detalles disponibles en <strong>Misión Mascota</strong>.</p>
                        <p>{{ route('pet.profile', $pet) }}</p>
                        <p>Impreso el {{ now()->format('d/m/Y') }}</p>
                    </td>

                    <!-- Right Logo Square -->
                    <td style="width: 30%; text-align: center; background: #f3f4f6;">
                        <img src="{{ public_path('storage/site/thumb-300x300.jpg') }}"
                             style="width: 100px; height: auto;"
                             alt="Misión Mascota Logo">
                    </td>
                </tr>
            </table>

        </div>


    </div>

</body>
</html>
