<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'IDM — Identificación de Mascota')</title>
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
        .header {
            background-color: #f3ece1;
            border-bottom: 1px solid #e2d5c3;
            padding: 28px 20px;
            text-align: center;
            color: #4a3a2c;
        }
        .header h1 { margin: 12px 0 0; font-size: 22px; color: #4a3a2c; }
        .header img { display: block; width: 160px; max-width: 60%; height: auto; margin: 0 auto; }
        .footer img { display: block; width: 120px; max-width: 40%; height: auto; margin: 0 auto 12px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .card {
            border: 1px solid #e5e7eb;
            background-color: #f9fafb;
            border-radius: 10px;
            padding: 16px 18px;
            margin: 0 0 20px;
            font-size: 14px;
        }
        .card .label { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .card .value { font-size: 17px; font-weight: 700; color: #111827; margin: 2px 0 10px; }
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
        <img src="https://cdn.useblocks.io/28299/240511_1924_dktATVF.png" alt="Misión Mascota">
        <h1>@yield('heading', 'IDM · Misión Mascota')</h1>
    </div>

    <div class="content">
        @yield('content')

        @if (! empty($actionUrl))
            <p style="text-align: center; margin: 28px 0 8px;">
                <a href="{{ $actionUrl }}" class="button-primary">@yield('cta', 'Ver mi IDM')</a>
            </p>
        @endif

        @yield('after-cta')

        <p class="note" style="text-align: center;">
            El IDM es un documento <strong>extraoficial</strong> emitido por Misión Mascota.
            No reemplaza ningún registro estatal.
        </p>
    </div>

    <div class="footer">
        <img src="https://cdn.useblocks.io/28299/240511_1924_LEipKRZ.png" alt="Misión Mascota">
        Misión Mascota — plataforma solidaria para reunir mascotas perdidas con sus familias.
    </div>
</div>
</body>
</html>
