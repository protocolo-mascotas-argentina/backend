<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Caminatas solidarias - Misión Mascota</title>
    <style @cspNonce>
        @page { size: A4; margin: 1.2cm; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; color: #222; line-height: 1.3; margin: 0; }
        .logo { text-align: center; }
        .logo img { height: 64px; }
        .title { text-align: center; font-size: 34px; font-weight: bold; color: #c2410c; margin: 18px 0 0; }
        .subtitle { text-align: center; font-size: 30px; font-weight: bold; color: #15803d; margin: 2px 0 14px; }
        .body { text-align: center; font-size: 16px; margin: 0 20px; }
        .zone { text-align: center; font-size: 22px; font-weight: bold; margin: 12px 0 0; text-transform: uppercase; }
        .section { font-size: 15px; font-weight: bold; margin: 20px 0 4px; }
        .hint { font-size: 11px; color: #555; margin: 0 0 6px; }
        table.searching { width: 100%; border-collapse: collapse; }
        table.searching th { font-size: 11px; text-transform: uppercase; color: #555; text-align: left; padding: 4px 6px; border-bottom: 2px solid #222; }
        table.searching td { height: 34px; border-bottom: 1px solid #999; }
        table.searching .gap { width: 4%; border: none; }
        table.join { width: 100%; margin-top: 18px; border-collapse: collapse; }
        table.join td { vertical-align: middle; }
        .qr img { width: 120px; height: 120px; }
        .join-text { font-size: 15px; padding-left: 14px; }
        .website { font-size: 16px; font-weight: bold; margin-top: 4px; }
        .thanks { margin-top: 18px; border: 2px dashed #999; border-radius: 8px; padding: 10px 14px; }
        .thanks p { margin: 0 0 8px; font-size: 13px; }
        table.signature { width: 100%; border-collapse: collapse; margin-top: 28px; }
        table.signature td { font-size: 10px; color: #555; border-top: 1px solid #222; padding-top: 3px; width: 48%; }
        .footer { margin-top: 14px; text-align: center; font-size: 10px; color: #555; }
    </style>
</head>
<body>

    <div class="logo"><img src="{{ $logo }}" alt="Misión Mascota"></div>

    <p class="title">¿Buscás a tu mascota?</p>
    <p class="subtitle">¡Nosotros también!</p>

    <p class="body">
        Sumate a las <strong>caminatas solidarias</strong> para que podamos buscar juntos barriendo la zona.
        Familias y vecinos salimos a caminar en grupo y buscamos a varias mascotas en un mismo recorrido.
        El punto de encuentro, siempre en un lugar público.
    </p>

    @if($zone)
        <p class="zone">Zona: {{ $zone }}</p>
    @endif

    <p class="section">Ya estamos buscando:</p>
    <p class="hint">Si tu mascota también falta, o encontraste una, anotala con su código MMN: el número de caso de su publicación en Misión Mascota.</p>
    <table class="searching">
        <tr>
            <th style="width: 30%;">Nombre de la mascota</th>
            <th style="width: 18%;">Código MMN</th>
            <th class="gap"></th>
            <th style="width: 30%;">Nombre de la mascota</th>
            <th style="width: 18%;">Código MMN</th>
        </tr>
        @for($row = 0; $row < $rows; $row++)
            <tr><td></td><td></td><td class="gap"></td><td></td><td></td></tr>
        @endfor
    </table>

    <table class="join">
        <tr>
            <td class="qr" style="width: 130px;"><img src="{{ $qr }}" alt="Código QR"></td>
            <td class="join-text">
                <strong>Escaneá el código para sumarte</strong> o entrá a:
                <div class="website">{{ $website }}</div>
            </td>
        </tr>
    </table>

    <div class="thanks">
        <p><strong>¡Gracias por dejarnos pegar esta carta!</strong> Cada comercio que nos abre la puerta nos acerca a un reencuentro.</p>
        <table class="signature">
            <tr>
                <td>Comercio</td>
                <td style="width: 4%; border: none;"></td>
                <td>Firma</td>
            </tr>
        </table>
    </div>

    <p class="footer">
        Impresa el {{ $printedAt->format('d/m/Y') }} · Válida hasta el {{ $validUntil->format('d/m/Y') }}.
        Pasada esa fecha, por favor retirala.
    </p>

</body>
</html>
