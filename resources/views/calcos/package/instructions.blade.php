<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $package->code() }} - Instrucciones para la imprenta</title>
    <style @cspNonce>
        @page { margin: 18mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #0f172a; line-height: 1.45; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .eyebrow { font-size: 7.5pt; letter-spacing: 2px; text-transform: uppercase; color: #0369a1; }
        h1 { font-size: 17pt; margin: 4px 0 2px; }
        h2 { font-size: 11pt; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #bae6fd; color: #0b1d3a; }
        table { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: top; }
        .qr { width: 30mm; height: 30mm; }
        .block { border: 1px solid #0b1d3a; margin-top: 10px; }
        .block td { border: 1px solid #0b1d3a; padding: 5px 7px; font-size: 8pt; }
        .block .label { display: block; font-size: 6.5pt; letter-spacing: 1px; text-transform: uppercase; color: #0369a1; }
        .spec td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .spec td.k { width: 38%; color: #475569; }
        .files td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; font-size: 7.5pt; }
        .hash { font-family: DejaVu Sans Mono, monospace; font-size: 6.5pt; word-break: break-all; color: #334155; }
        ul { margin: 0; padding-left: 16px; }
        li { margin-bottom: 3px; }
        .note { font-size: 8pt; color: #475569; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="eyebrow">Misión Mascota · Archivos para imprenta</div>
                <h1>Instrucciones para la imprenta</h1>
                <div class="mono" style="font-size: 12pt; font-weight: bold;">{{ $package->code() }}</div>
            </td>
            <td style="width: 32mm; text-align: right;">
                <img src="{{ $qr }}" class="qr" alt="QR de verificación">
                <div class="note" style="text-align: center;">Verificá el paquete</div>
            </td>
        </tr>
    </table>

    <table class="block">
        <tr>
            <td><span class="label">Emitido a</span>{{ $package->user?->name ?? $package->holder_label }}</td>
            <td><span class="label">Titular (público)</span>{{ $package->holder_label }}</td>
            <td><span class="label">Fecha de emisión</span>{{ $package->created_at->format('d/m/Y') }}</td>
            <td><span class="label">Descarga disponible hasta</span>{{ $package->expires_at->format('d/m/Y') }}</td>
        </tr>
    </table>

    <p class="note">Verificación: <span class="mono">{{ $verifyUrl }}</span></p>

    @foreach($package->versions as $version)
        <h2>{{ $version->calcoModel->name }} · {{ $version->label() }}</h2>
        <table class="spec">
            @foreach($version->calcoModel->specSheet() as $row)
                <tr><td class="k">{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>
            @endforeach
            <tr><td class="k">Archivo maestro</td><td>{{ $version->width_px }} × {{ $version->height_px }} px · {{ $version->calcoModel->effectiveDpi($version->width_px, $version->height_px) }} dpi efectivos</td></tr>
        </table>
    @endforeach

    <h2>Cómo imprimir</h2>
    <ul>
        <li>Imprimir al 100 %: el PNG ya incluye el sangrado indicado en la ficha. No reescalar, recortar ni recomprimir.</li>
        <li>Cortar sobre la línea del troquel (archivo <span class="mono">-troquel.svg</span>, trazo «CutContour»), alineado con el PNG en el origen.</li>
        <li>Mantener el contenido dentro de la zona segura; el fondo blanco es el blanco del material.</li>
        <li>Respetar material, adhesivo, acabado y tipo de corte de la ficha técnica.</li>
        <li>Antes de imprimir, comparar los SHA-256 de abajo con los del archivo recibido y con el código QR.</li>
    </ul>

    <h2>Archivos del paquete</h2>
    <table class="files">
        @foreach($files as $name => $sha256)
            <tr>
                <td class="mono" style="width: 40%;">{{ $name }}</td>
                <td class="hash">{{ $sha256 }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Condiciones de uso</h2>
    @include('store.calcos._terms')
    <p class="note" style="margin-top: 8px;">Condiciones aceptadas al generar el paquete (versión {{ $package->terms_version }}).</p>
</body>
</html>
