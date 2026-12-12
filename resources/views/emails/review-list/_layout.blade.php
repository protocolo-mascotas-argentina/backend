<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Lista de revisión')</title>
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
        .header { background-color: #f97316; padding: 28px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .entry { border: 1px solid #e5e7eb; border-radius: 12px; margin: 0 0 24px; overflow: hidden; }
        .entry img.picture { display: block; width: 100%; height: auto; }
        .entry .body { padding: 16px; font-size: 14px; }
        .entry .ref { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .entry .name { font-size: 17px; font-weight: 700; color: #111827; margin: 4px 0; }
        .sighting { background: #fef2f2; border-left: 4px solid #dc2626; color: #450a0a; border-radius: 0 8px 8px 0; padding: 12px 14px; margin: 0 0 12px; font-size: 13px; line-height: 1.5; }
        .transit { background: #fffbeb; border-left: 4px solid #d97706; color: #451a03; border-radius: 0 8px 8px 0; padding: 12px 14px; margin: 0 0 12px; font-size: 13px; line-height: 1.5; }
        .entry .closed { display: inline-block; background: #e5e7eb; color: #374151; border-radius: 999px; padding: 2px 10px; font-size: 12px; }
        .photos { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .photos td { padding: 2px; width: 25%; }
        .photos img { display: block; width: 100%; height: auto; border-radius: 6px; }
        .quote { border-left: 3px solid #f97316; padding: 4px 12px; color: #4b5563; margin: 12px 0 0; }
        .button-primary {
            display: inline-block;
            background-color: #f97316;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
        }
        .button-secondary {
            display: inline-block;
            background-color: #ffffff;
            color: #f97316 !important;
            border: 2px solid #f97316;
            text-decoration: none;
            padding: 8px 18px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        .note { font-size: 13px; color: #6b7280; }
        .footer { padding: 20px 30px 32px; font-size: 12px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>@yield('heading', 'Misión Mascota')</h1>
    </div>

    <div class="content">
        @yield('content')

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">@yield('cta', 'Abrir la lista')</a>
        </p>

        <p class="note" style="text-align: center;">
            Este enlace es personal y vence en {{ $linkDays }} {{ $linkDays === 1 ? 'día' : 'días' }}: no lo compartas. Si vence, desde la misma
            página podés pedir uno nuevo a este correo.
        </p>

        <p class="note" style="text-align: center;">
            Referencia de la lista: <strong>{{ $reviewList->reference() }}</strong>.
            Mencionala si nos escribís.
        </p>
    </div>

    <div style="padding: 0 30px 24px;">
        <x-emails.donate-cta />
    </div>

    <div class="footer">
        Misión Mascota — plataforma solidaria para reunir mascotas perdidas con sus familias.
    </div>
</div>
</body>
</html>
