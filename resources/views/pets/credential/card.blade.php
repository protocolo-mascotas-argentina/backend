{{--
    Hoja imprimible del IDM: frente y dorso en tamaño tarjeta (85.6 × 54 mm),
    uno al lado del otro sobre A4, con el pliegue en el borde compartido. Se arma
    al vuelo desde la versión vigente, así una credencial reemitida nunca se
    imprime con datos viejos.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>IDM {{ $credential->reference() }}</title>
    <style @cspNonce>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 8pt; }

        .sheet-title { text-align: center; color: #4f46e5; font-size: 12pt; font-weight: bold; margin-bottom: 1.5mm; }
        .sheet-note { text-align: center; color: #6b7280; font-size: 8pt; margin-bottom: 6mm; }

        .sheet { width: 172mm; margin: 0 auto; border-collapse: collapse; table-layout: fixed; }
        .sheet td { width: 86mm; height: 54mm; padding: 0; border: 0.3mm dashed #9ca3af; }
        .fold { border-left-style: dotted; }
        .pane { position: relative; height: 47mm; padding: 3.5mm; }
        .pane-front { background-color: #eef2ff; }

        table.row { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.row td { vertical-align: top; padding: 0; border: 0; height: auto; }

        .label { color: #6b7280; font-size: 6pt; text-transform: uppercase; letter-spacing: 0.3pt; }
        .value { font-size: 8pt; font-weight: bold; line-height: 1.2; }
        .text { font-size: 6.5pt; line-height: 1.2; }
        .brand { color: #4f46e5; font-weight: bold; font-size: 7.5pt; letter-spacing: 0.5pt; }
        .reference { font-size: 11pt; font-weight: bold; letter-spacing: 0.8pt; line-height: 1; }
        .name { font-size: 10.5pt; font-weight: bold; line-height: 1.1; margin: 0 0 1.5mm; }
        .photo { width: 22mm; height: 22mm; border-radius: 1.5mm; }
        .pinned { position: absolute; top: 9.5mm; }
        .qr { width: 16mm; height: 16mm; }
        .strip { position: absolute; left: 3.5mm; right: 3.5mm; bottom: 3mm; }
        .disclaimer { color: #6b7280; font-size: 5.5pt; line-height: 1.3; }
        .gap { margin-top: 1.4mm; }

        .print-tips { width: 172mm; margin: 7mm auto 0; color: #6b7280; font-size: 8pt; line-height: 1.5; }
        .print-tips li { margin-bottom: 1mm; }
    </style>
</head>
<body>

<div class="sheet-title">IDM · Identificación de Mascota</div>
<div class="sheet-note">{{ $credential->pet_name }} · {{ $credential->reference() }}</div>

<table class="sheet">
    <tr>
        {{-- Frente --}}
        <td>
            <div class="pane pane-front">
                <table class="row" style="height: 6mm;">
                    <tr>
                        <td><div class="brand">MISIÓN MASCOTA</div></td>
                        <td style="text-align: right;"><div class="reference">{{ $credential->reference() }}</div></td>
                    </tr>
                </table>

                @if($photo)
                    <img src="{{ $photo }}" class="photo pinned" style="left: 3.5mm;" alt="">
                @endif

                <div class="pinned" style="right: 3.5mm; width: 16mm; text-align: center;">
                    <img src="{{ $qr }}" class="qr" alt="QR">
                    <div class="label" style="margin-top: 0.8mm;">Escaneá</div>
                </div>

                <div style="margin-left: {{ $photo ? '23mm' : '0' }}; margin-right: 17mm;">
                    <div class="name">{{ $credential->pet_name }}</div>

                    <div class="label">Raza</div>
                    <div class="value">{{ $breed }}</div>

                    <div class="label gap">Sexo · Nacimiento</div>
                    <div class="value" style="font-size: 7.5pt;">{{ $credential->gender === 'F' ? 'Hembra' : 'Macho' }}@if($pet?->date_of_birth) · {{ $pet->is_exact_dob ? $pet->date_of_birth->format('d/m/Y') : $pet->date_of_birth->format('m/Y').' aprox.' }}@endif</div>
                </div>

                <div class="strip">
                    <table class="row">
                        <tr>
                            <td>
                                <div class="label">Vigencia</div>
                                <div class="value">{{ $credential->expires_at ? 'hasta '.$credential->expires_at->format('d/m/Y') : 'sin vencimiento' }}</div>
                            </td>
                            <td>
                                <div class="label">Zona</div>
                                <div class="value">{{ collect([$credential->location?->city, $credential->location?->state])->filter()->implode(', ') ?: '—' }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </td>

        {{-- Dorso --}}
        <td class="fold">
            <div class="pane">
                <table class="row">
                    <tr>
                        <td><div class="brand">{{ $credential->reference() }}</div></td>
                        <td style="text-align: right;">
                            <div class="label">Emitido {{ $credential->registered_at?->format('d/m/Y') }} · v{{ $credential->version }}</div>
                        </td>
                    </tr>
                </table>

                <table class="row" style="margin-top: 2mm;">
                    <tr>
                        <td>
                            <div class="label">Microchip</div>
                            <div class="value">{{ $credential->microchip_id ?: 'Sin microchip' }}</div>
                        </td>
                        <td>
                            <div class="label">Tatuaje</div>
                            <div class="value">{{ $credential->tattoo_code ?: '—' }}</div>
                        </td>
                    </tr>
                </table>

                <div class="label gap">Señas particulares</div>
                <div class="text">{{ $marks ?: '—' }}</div>

                @if($health)
                    <div class="label gap">Salud</div>
                    <div class="text">{{ $health }}</div>
                @endif

                <div class="strip">
                    <div class="disclaimer">Documento extraoficial. No reemplaza ningún registro estatal.</div>
                    <div class="disclaimer">Escaneá el QR del frente o verificá en {{ $verifyUrl }}</div>
                </div>
            </div>
        </td>
    </tr>
</table>

<ul class="print-tips">
    <li>Imprimí esta hoja en tamaño real (escala 100%, sin «ajustar a la página»).</li>
    <li>Recortá por la línea de puntos exterior y doblá por la línea punteada del medio: el dorso queda detrás del frente.</li>
    <li>Al escanear el QR, quien encuentre a {{ $credential->pet_name }} llega a la ficha con los datos de contacto vigentes.</li>
</ul>

</body>
</html>
