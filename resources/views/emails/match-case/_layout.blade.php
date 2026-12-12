<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Posible coincidencia')</title>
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
        .pets { width: 100%; border-collapse: collapse; margin: 8px 0 24px; }
        .pets td {
            width: 50%;
            vertical-align: top;
            padding: 16px;
            border: 1px solid #e5e7eb;
            background-color: #f9fafb;
            font-size: 14px;
        }
        .pets .label { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .pets .name { font-size: 17px; font-weight: 700; color: #111827; margin: 4px 0; }
        .button-primary {
            display: inline-block;
            background-color: #f97316;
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
        <h1>@yield('heading', 'Misión Mascota')</h1>
    </div>

    <div class="content">
        @yield('content')

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">@yield('cta', 'Ver la coincidencia')</a>
        </p>

        @if ($personalLink ?? true)
            <p class="note" style="text-align: center;">
                Este enlace es personal: no lo compartas, te identifica como parte de este caso.
            </p>
        @endif

        <p class="note" style="text-align: center;">
            Referencia del caso: <strong>{{ $matchCase->reference() }}</strong>.
            Mencionala si nos escribís por este caso.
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
