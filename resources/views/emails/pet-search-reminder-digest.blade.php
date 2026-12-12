<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seguimos acompañando la búsqueda</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#171717;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0" border="0" width="680" style="width:100%;max-width:680px;background:#ffffff;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background:#374151;padding:24px 32px;color:#ffffff;">
                            <div style="font-size:28px;line-height:34px;font-weight:bold;">Seguimos acompañando la búsqueda</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px 0;">Hola {{ $contactName }},</p>
                            <p style="margin:0 0 24px 0;">Te escribimos en un solo correo para acompañarte con tus publicaciones activas y evitar enviarte varios mensajes seguidos. Si siguen vigentes, por favor renovalas. Si ya pasó algo, contánoslo para actualizar o cerrar cada aviso.</p>

                            @foreach($posts as $item)
                                <table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 24px 0;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;">
                                    <tr>
                                        <td style="padding:24px;">
                                            <div style="font-size:22px;line-height:28px;font-weight:bold;margin:0 0 12px 0;color:{{ $item['type'] === 'lost' ? '#d12e43' : '#0284c7' }};">
                                                @if($item['type'] === 'lost')
                                                    Seguimos buscando a {{ $item['pet_name'] }}
                                                @else
                                                    Seguimos buscando a su familia
                                                @endif
                                            </div>

                                            <p style="margin:0 0 16px 0;">
                                                @if($item['type'] === 'lost')
                                                    Seguimos difundiendo a <strong>{{ $item['pet_name'] }}</strong> y acompañando su búsqueda.
                                                @else
                                                    Seguimos acompañando la búsqueda de la familia de <strong>{{ $item['pet_name'] }}</strong>.
                                                @endif
                                            </p>

                                            @if($item['is_expired'])
                                                <p style="margin:0 0 16px 0;">
                                                    @if($item['type'] === 'lost')
                                                        Tu publicación está vencida, pero seguimos buscando por un tiempo más. Si la búsqueda sigue activa, te pedimos que la renueves para avisarnos que el caso sigue vigente. Si no recibimos novedades, el aviso puede ser removido por falta de contacto de la persona responsable de la publicación.
                                                    @else
                                                        Tu publicación está vencida, pero seguimos buscando a su familia por un tiempo más. Si todavía la tenés con vos y la búsqueda sigue activa, te pedimos que la renueves para avisarnos que el caso sigue vigente. Si no recibimos novedades, el aviso puede ser removido por falta de contacto de la persona responsable de la publicación.
                                                    @endif
                                                </p>
                                            @else
                                                <p style="margin:0 0 16px 0;">
                                                    @if($item['type'] === 'lost')
                                                        Si la búsqueda sigue activa, te pedimos que renueves la publicación para avisarnos que el caso sigue vigente. Si ya pasó algo, también es importante que nos lo cuentes para actualizar o dar de baja el aviso.
                                                    @else
                                                        Si todavía la tenés con vos y la búsqueda sigue activa, te pedimos que renueves la publicación para avisarnos que el caso sigue vigente. Si ya hubo un reencuentro, una adopción o cualquier otro desenlace, contanos qué pasó para actualizar o cerrar el aviso.
                                                    @endif
                                                </p>
                                            @endif

                                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 16px 0;">
                                                <tr>
                                                    <td style="padding:0 12px 12px 0;">
                                                        <a href="{{ $item['renew_url'] }}" style="display:inline-block;background:#722ed1;color:#ffffff;text-decoration:none;padding:14px 20px;border-radius:10px;font-weight:bold;">Renovar publicación</a>
                                                    </td>
                                                    <td style="padding:0 12px 12px 0;">
                                                        <a href="{{ $item['reunited_url'] }}" style="display:inline-block;background:#16a34a;color:#ffffff;text-decoration:none;padding:14px 20px;border-radius:10px;font-weight:bold;">Avisar reencuentro</a>
                                                    </td>
                                                    <td style="padding:0 0 12px 0;">
                                                        <a href="{{ $item['secondary_url'] }}" style="display:inline-block;background:{{ $item['type'] === 'lost' ? '#555555' : '#0284c7' }};color:#ffffff;text-decoration:none;padding:14px 20px;border-radius:10px;font-weight:bold;">{{ $item['secondary_label'] }}</a>
                                                    </td>
                                                </tr>
                                            </table>

                                            @if($item['journey'])
                                                <table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 16px 0;background:#f5f3ff;border:1px solid #ddd6fe;border-radius:12px;">
                                                    <tr>
                                                        <td style="padding:20px;">
                                                            <div style="font-size:13px;line-height:18px;text-transform:uppercase;letter-spacing:1px;color:#6b7280;margin:0 0 8px 0;">Tu recorrido &middot; {{ $item['journey']['done'] }} de {{ $item['journey']['total'] }} pasos</div>
                                                            <div style="font-size:18px;line-height:24px;font-weight:bold;margin:0 0 12px 0;">Lo que más ayuda ahora</div>

                                                            @foreach($item['journey']['steps'] as $step)
                                                                <div style="margin:0 0 16px 0;">
                                                                    <div style="font-weight:bold;margin:0 0 4px 0;">{{ $step['title'] }}</div>
                                                                    <div style="color:#4b5563;">{{ $step['body'] }}</div>
                                                                    @if($step['video'])
                                                                        <div style="margin:10px 0 0 0;">
                                                                            <a href="{{ $step['video']['watchUrl'] }}" style="display:block;">
                                                                                <img src="{{ $step['video']['thumbnailUrl'] }}" alt="{{ $step['title'] }}" width="280" style="display:block;width:100%;max-width:280px;border-radius:10px;border:1px solid #ddd6fe;">
                                                                            </a>
                                                                        </div>
                                                                    @endif
                                                                    @if($step['ctaUrl'])
                                                                        <div style="margin:8px 0 0 0;">
                                                                            <a href="{{ $step['ctaUrl'] }}" style="color:#6d28d9;font-weight:bold;text-decoration:underline;">{{ $step['ctaLabel'] ?? 'Hacerlo ahora' }}</a>
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                            @endforeach

                                                            <a href="{{ $item['journey']['url'] }}" style="display:inline-block;background:#6d28d9;color:#ffffff;text-decoration:none;padding:14px 20px;border-radius:10px;font-weight:bold;">Ver mi recorrido completo</a>
                                                        </td>
                                                    </tr>
                                                </table>
                                            @endif

                                            @if($item['thumbnail_url'])
                                                <img src="{{ $item['thumbnail_url'] }}" alt="{{ $item['pet_name'] }}" style="display:block;width:100%;max-width:584px;border-radius:12px;">
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endforeach
                        </td>
                    </tr>

                    @if($sponsor)
                        <tr>
                            <td style="padding:0 24px;">
                                @include('emails._sponsor-footer')
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:0 24px 24px;">
                            <x-emails.community-cta />
                            <x-emails.donate-cta />
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
