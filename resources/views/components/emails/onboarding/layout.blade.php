{{-- Marco común de los correos de bienvenida (publicación perdida / encontrada).
     Tablas y estilos inline porque Gmail y Outlook descartan casi todo el CSS
     de <style>; los pasos heredan el color de acento vía @aware. --}}
@props([
    'title',
    'preheader',
    'caseNumber',
    'caseCaption',
    'caseHint',
    'actionUrl',
    'footerReason',
    'communityWalks' => true,
    'accent' => '#df3328',
    'accentSoft' => '#fef2f2',
    'accentDark' => '#b91c1c',
])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $title }}</title>
    <style>
        @media only screen and (max-width: 620px) {
            .mm-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .mm-h1 { font-size: 22px !important; }
            .mm-case { font-size: 28px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f3f4f6;font-size:1px;line-height:1px;">
        {{ $preheader }}
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                       style="max-width:600px;background-color:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#1f2937;">
                    <tr>
                        <td align="center" style="background-color:#ffffff;padding:24px 20px 20px;">
                            <a href="{{ url('/') }}">
                                <img src="https://cdn.useblocks.io/28299/240511_1924_dktATVF.png" alt="Misión Mascota Argentina"
                                     width="170" style="display:block;width:170px;max-width:100%;height:auto;border:0;">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="height:4px;line-height:4px;font-size:0;background-color:{{ $accent }};">&nbsp;</td>
                    </tr>

                    <tr>
                        <td class="mm-pad" style="padding:36px 40px 8px;">
                            <span style="display:inline-block;background-color:{{ $accentSoft }};color:{{ $accentDark }};font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;padding:5px 12px;border-radius:999px;">
                                &#10003;&nbsp; Publicación activa
                            </span>
                            {{ $intro }}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                   style="margin:20px 0 0;background-color:#fffbeb;border:1px solid #f59e0b;border-left:5px solid #f59e0b;border-radius:8px;">
                                <tr>
                                    <td style="padding:16px 20px;font-size:15px;line-height:1.6;color:#78350f;">
                                        <p style="margin:0 0 6px;font-size:16px;font-weight:800;color:#78350f;">
                                            &#9888;&#65039;&nbsp; Por favor, leé todo este correo con atención
                                        </p>
                                        <p style="margin:0;">
                                            Cada paso tiene información importante para el caso, incluida cómo protegerte de estafas. Tomate unos minutos para leerlo completo y guardalo: te va a servir como guía en los próximos días.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="mm-pad" style="padding:16px 40px 8px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                   style="background-color:{{ $accentSoft }};border:1px solid {{ $accent }};border-radius:10px;">
                                <tr>
                                    <td align="center" style="padding:22px 20px 24px;">
                                        <p style="margin:0;font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $accentDark }};">
                                            {{ $caseCaption }}
                                        </p>
                                        <p class="mm-case" style="margin:4px 0 6px;font-size:34px;font-weight:800;letter-spacing:0.03em;color:{{ $accent }};">
                                            {{ $caseNumber }}
                                        </p>
                                        <p style="margin:0 0 18px;font-size:13px;line-height:1.5;color:#6b7280;">
                                            {{ $caseHint }}
                                        </p>
                                        <table role="presentation" cellpadding="0" cellspacing="0" align="center">
                                            <tr>
                                                <td style="border-radius:8px;background-color:{{ $accent }};">
                                                    <a href="{{ $actionUrl }}"
                                                       style="display:inline-block;padding:13px 32px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px;">
                                                        Ver mi publicación
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="mm-pad" style="padding:8px 40px 0;">
                            {{ $slot }}
                        </td>
                    </tr>

                    <tr>
                        <td class="mm-pad" style="padding:8px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                   style="background-color:#f9fafb;border-left:4px solid #9ca3af;border-radius:6px;">
                                <tr>
                                    <td style="padding:18px 22px;font-size:14px;line-height:1.6;color:#4b5563;">
                                        <p style="margin:0 0 8px;font-size:15px;font-weight:700;color:#111827;">Importante: cómo podemos ayudarte</p>
                                        <p style="margin:0 0 8px;">
                                            Misión Mascota puede colaborar con la difusión, pero nuestro trabajo principal es registrar, organizar y dar seguimiento a cada caso para buscar posibles coincidencias con mascotas perdidas, encontradas o avistadas en todo el país.
                                        </p>
                                        <p style="margin:0;">
                                            Nuestro acompañamiento complementa, pero no reemplaza, la búsqueda activa, la difusión en tu zona ni el contacto con vecinos y agrupaciones locales.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="mm-pad" style="padding:28px 40px 8px;font-size:16px;line-height:1.6;color:#1f2937;">
                            {{ $closing }}
                            <p style="margin:16px 0 0;">
                                Un abrazo,<br>
                                <strong>El equipo de Misión Mascota</strong>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td class="mm-pad" style="padding:8px 40px 24px;">
                            <x-emails.community-cta :walks="$communityWalks" />
                            <x-emails.donate-cta />
                        </td>
                    </tr>

                    <tr>
                        <td class="mm-pad" align="center" style="background-color:#f9fafb;border-top:1px solid #e5e7eb;padding:22px 40px;font-size:12px;line-height:1.6;color:#6b7280;">
                            <p style="margin:0 0 6px;">{{ $footerReason }}</p>
                            <p style="margin:0;">
                                <a href="{{ url('/') }}" style="color:#4b5563;text-decoration:underline;">Misión Mascota Argentina</a>
                                &nbsp;·&nbsp; Plataforma solidaria para reunir mascotas con sus familias
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
