<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tu cuenta tiene restricciones</title>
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
        .header { background-color: #0b1d3a; padding: 28px 20px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 22px; }
        .content { padding: 32px 30px; }
        .content p { margin: 0 0 16px; }
        .details { width: 100%; border-collapse: collapse; margin: 8px 0 24px; font-size: 14px; }
        .details td { padding: 10px 14px; border: 1px solid #e5e7eb; vertical-align: top; }
        .details td.label { width: 32%; background-color: #f9fafb; font-weight: 600; color: #111827; }
        .button-primary {
            display: inline-block;
            background-color: #0369a1;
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
        <h1>Tu cuenta tiene restricciones</h1>
    </div>
    <div class="content">
        <p>Hola {{ $user->name }},</p>

        <p>El equipo de Misión Mascota registró actividad en tu cuenta que no sigue las reglas de la comunidad. Mientras tanto, tu cuenta tiene algunas funciones limitadas:</p>

        <table class="details">
            @foreach ($restrictions as $restriction)
                <tr><td>{{ $restriction }}</td></tr>
            @endforeach
        </table>

        <p>Tus publicaciones y las conversaciones que ya tenés siguen funcionando.</p>

        <p>En tu página de confianza podés ver el motivo y pedirle al equipo que lo revise.</p>

        <p style="text-align: center; margin: 28px 0;">
            <a href="{{ $actionUrl }}" class="button-primary">Ver mi confianza</a>
        </p>

        <p class="note">Si creés que es un error, respondé desde esa página y lo revisamos.</p>
    </div>
    <div class="footer">
        Misión Mascota · Ayudamos a que las mascotas vuelvan a casa.
    </div>
</div>
</body>
</html>
