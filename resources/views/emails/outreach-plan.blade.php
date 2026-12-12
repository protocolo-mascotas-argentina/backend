<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grupos para difundir tu caso</title>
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
        .header { background-color: #555555; padding: 32px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .groups {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 8px 0 24px;
            font-size: 14px;
        }
        .groups p { margin: 0 0 10px; }
        .groups a { color: #2563eb; }
        .reminder {
            background-color: #fffbeb;
            border: 1px solid #fcd34d;
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            padding: 16px 20px;
            margin: 0 0 24px;
        }
        .reminder p { margin: 0 0 10px; }
        .reminder p:last-child { margin-bottom: 0; }
        .reminder .mmn {
            display: inline-block;
            background-color: #ffffff;
            border: 1px solid #fcd34d;
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 18px;
            font-weight: 700;
            color: #b45309;
            letter-spacing: 0.5px;
        }
        .reminder a { color: #b45309; word-break: break-all; }
        .button-primary {
            display: inline-block;
            background-color: #16a34a;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
        }
        .muted { color: #6b7280; font-size: 13px; }
        .footer { padding: 28px 30px; text-align: center; background-color: #555555; }
        .footer .muted { color: #d1d5db; }
        .footer-logo { width: 160px; height: auto; margin: 0 auto 12px; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Grupos para difundir tu caso</h1>
        </div>
        <div class="content">
            <p>Hola{{ $recipientName !== '' ? ' '.$recipientName : '' }},</p>

            <p>
                Armamos una lista de grupos comunitarios de tu zona donde conviene publicar el caso de
                <strong>{{ $plan->pet?->name }}</strong> (MMN {{ $plan->pet?->id }}).
                Publicar en varios grupos multiplica las chances de que alguien lo reconozca.
            </p>

            <div class="reminder">
                <p><strong>Importante: sumá el número MMN a cada publicación.</strong></p>
                <p class="mmn">MMN {{ $plan->pet?->id }}</p>
                <p>
                    Escribilo en el texto que publiques en cada grupo. Con ese número cualquier persona
                    puede consultar la ficha completa de {{ $plan->pet?->name }} en Misión Mascota:
                </p>
                <p><a href="{{ $petProfileUrl }}">{{ $petProfileUrl }}</a></p>
            </div>

            <div class="groups">
                @foreach ($targets as $target)
                    <p>
                        <a href="{{ $target->socialGroup->url }}">{{ $target->socialGroup->name }}</a>
                        <span class="muted">
                            — {{ $target->socialGroup->platform->label() }}@if ($target->socialGroup->area_label), {{ $target->socialGroup->area_label }}@endif
                        </span>
                    </p>
                @endforeach
            </div>

            <p>
                Desde el enlace de abajo podés ir marcando cada grupo a medida que publicás, así sabés en
                cuáles ya difundiste y cuáles te quedan pendientes.
            </p>

            <p style="text-align: center; margin: 32px 0 24px;">
                <a href="{{ $planUrl }}" class="button-primary">Ver mi lista de difusión</a>
            </p>

            <p class="muted">
                Guardá este correo: el enlace es personal y te devuelve siempre a la misma lista.
            </p>

            <p>Equipo de Misión Mascota</p>
        </div>
        <div style="padding: 0 30px 30px;">
            <x-emails.community-cta />
            <x-emails.donate-cta />
        </div>

        <div class="footer">
            <a href="{{ url('/') }}">
                <img src="https://cdn.useblocks.io/28299/240511_1924_LEipKRZ.png" alt="Misión Mascota" class="footer-logo">
            </a>
            <p class="muted">Misión Mascota — Red de reunificación de mascotas</p>
        </div>
    </div>
</body>
</html>
