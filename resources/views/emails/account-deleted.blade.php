<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tu cuenta fue eliminada</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f3f4f6;
            line-height: 1.6;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
        }
        .header {
            background-color: #555555;
            padding: 40px 20px;
            text-align: center;
        }
        .header img {
            max-width: 200px;
            height: auto;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 22px;
            font-weight: 700;
            color: #171717;
            margin-bottom: 20px;
        }
        .text {
            font-size: 16px;
            color: #171717;
            margin-bottom: 16px;
        }
        .reason-box {
            background-color: #f9fafb;
            border-left: 4px solid #f59e0b;
            padding: 16px 20px;
            margin: 24px 0;
            font-size: 14px;
            color: #374151;
        }
        .footer {
            background-color: #555555;
            padding: 30px;
            text-align: center;
            color: #ffffff;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="{{ url('/') }}">
                <img src="https://cdn.useblocks.io/28299/240511_1924_dktATVF.png" alt="Misión Mascota Argentina">
            </a>
        </div>

        <div class="content">
            <div class="greeting">Hola {{ $recipientName }},</div>

            <div class="text">
                Confirmamos que tu cuenta de <strong>Misión Mascota</strong> fue eliminada según tu solicitud.
            </div>

            @if ($outcome === 'anonymized')
                <div class="text">
                    Para preservar la integridad de las publicaciones de mascotas en las que participaste, tus datos personales fueron anonimizados y tu acceso fue removido. Las fichas de mascotas asociadas siguen disponibles para la comunidad sin tu información de contacto.
                </div>
            @else
                <div class="text">
                    Eliminamos tu cuenta y tus datos personales. Las fichas de mascotas que publicaste se conservaron para la comunidad, sin tu información personal asociada.
                </div>
            @endif

            <div class="reason-box">
                <strong>Motivo indicado:</strong><br>
                {{ $reason }}
            </div>

            <div class="text">
                Si esta solicitud no la hiciste vos, escribinos cuanto antes a
                <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.
            </div>

            <div class="text">
                Gracias por haber sido parte de la comunidad. 🐾
            </div>
        </div>

        <div class="footer">
            <div>{{ config('app.name') }}</div>
            <div><a href="{{ url('/') }}" style="color: #ffffff; text-decoration: underline;">{{ config('biz.site_host') }}</a></div>
        </div>
    </div>
</body>
</html>
