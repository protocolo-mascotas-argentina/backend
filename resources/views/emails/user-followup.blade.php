<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Te queremos ayudar - Misión Mascota</title>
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
            font-size: 24px;
            font-weight: 700;
            color: #171717;
            margin-bottom: 20px;
        }
        .text {
            font-size: 16px;
            color: #171717;
            margin-bottom: 20px;
        }
        .button-container {
            text-align: center;
            margin: 40px 0;
        }
        .button {
            display: inline-block;
            padding: 16px 40px;
            background-color: #25D366;
            color: #ffffff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 16px;
        }
        .info-section {
            background-color: #fef3c7;
            padding: 30px;
            border-radius: 10px;
            margin: 30px 0;
            border-left: 4px solid #f59e0b;
        }
        .info-title {
            font-size: 18px;
            font-weight: 700;
            color: #92400e;
            margin-bottom: 15px;
        }
        .info-text {
            font-size: 14px;
            color: #78350f;
            line-height: 1.6;
        }
        .help-section {
            background-color: #f0fdf4;
            padding: 30px;
            border-radius: 10px;
            margin: 30px 0;
            border-left: 4px solid #22c55e;
        }
        .help-title {
            font-size: 18px;
            font-weight: 700;
            color: #166534;
            margin-bottom: 15px;
        }
        .help-text {
            font-size: 14px;
            color: #166534;
            line-height: 1.6;
        }
        .community-section {
            background-color: #eff6ff;
            padding: 30px;
            border-radius: 10px;
            margin: 30px 0;
            border-left: 4px solid #3b82f6;
        }
        .community-title {
            font-size: 18px;
            font-weight: 700;
            color: #1e40af;
            margin-bottom: 15px;
        }
        .community-text {
            font-size: 14px;
            color: #1e3a8a;
            line-height: 1.6;
        }
        .community-list {
            margin: 15px 0;
            padding-left: 20px;
        }
        .community-list li {
            margin-bottom: 8px;
        }
        .footer {
            background-color: #555555;
            padding: 40px 30px;
            text-align: center;
            color: #ffffff;
        }
        .footer-text {
            font-size: 14px;
            margin-bottom: 20px;
        }
        .social-links {
            margin: 20px 0;
        }
        .social-links a {
            display: inline-block;
            margin: 0 10px;
        }
        .social-links img {
            width: 32px;
            height: 32px;
        }
        .footer-logo {
            max-width: 80px;
            margin-top: 20px;
        }
        @media only screen and (max-width: 600px) {
            .content {
                padding: 30px 20px;
            }
            .info-section, .help-section {
                padding: 20px;
            }
            .greeting {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <a href="{{ url('/') }}">
                <img src="https://cdn.useblocks.io/28299/240511_1924_dktATVF.png" alt="Misión Mascota Argentina">
            </a>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">
                Hola {{ $user->name }},
            </div>

            <div class="text">
                Notamos que te registraste en <strong>Misión Mascota Argentina</strong> pero todavía no cargaste ningún reporte de mascota perdida, encontrada o avistada.
            </div>

            <div class="text">
                Queremos asegurarnos de que todo esté bien. Si tuviste algún problema al intentar completar un formulario, estamos para ayudarte.
            </div>

            <!-- Help Section -->
            <div class="help-section">
                <div class="help-title">Estamos para ayudarte</div>
                <div class="help-text">
                    Si tuviste dificultades técnicas o dudas sobre cómo cargar una publicación, no dudes en contactarnos por WhatsApp. Te responderemos lo antes posible y te guiaremos paso a paso.
                </div>
            </div>

            <!-- Community Section -->
            <div class="community-section">
                <div class="community-title">Una comunidad de vecinos para vecinos</div>
                <div class="community-text">
                    Misión Mascota es una comunidad colaborativa y también damos la bienvenida a:
                    <ul class="community-list">
                        <li><strong>Agrupaciones vecinales:</strong> administradores de grupos de Facebook, cuentas de Instagram barriales o de difusión de mascotas perdidas</li>
                        <li><strong>Comercios y profesionales del rubro:</strong> veterinarias, pet shops y otros espacios relacionados con mascotas</li>
                    </ul>
                    Si representás a alguna de estas organizaciones y querés sumarte, escribinos por WhatsApp para contarte cómo participar.
                </div>
            </div>

            <!-- WhatsApp Button -->
            <div class="button-container">
                <a href="{{ $whatsappUrl }}" class="button">
                    CONTACTANOS POR WHATSAPP
                </a>
            </div>

            <!-- Warning Section -->
            <div class="info-section">
                <div class="info-title">Aviso importante sobre acceso interno</div>
                <div class="info-text">
                    Si tu intención es acceder a herramientas internas de la plataforma (administración, gestión de contenidos, etc.), necesitás comunicarte previamente con nosotros por WhatsApp para que podamos darte los permisos correspondientes.
                    <br><br>
                    <strong>Las cuentas sin actividad pueden ser bloqueadas</strong> como medida de protección para los miembros de nuestra comunidad.
                </div>
            </div>

            <div class="text">
                Si simplemente te registraste por curiosidad o todavía no necesitás usar la plataforma, no hay problema. Tu cuenta seguirá disponible cuando la necesites.
            </div>
        </div>

        <div style="padding: 0 30px 30px;">
            <x-emails.community-cta />
            <x-emails.donate-cta />
        </div>

        <!-- Footer -->
        <div class="footer">

            <div class="footer-text">
                Recibiste este correo porque te registraste en Misión Mascota Argentina.
            </div>

            <div class="footer-text">
                <a href="{{ url('/') }}" style="color: #ffffff; text-decoration: underline;">Visitar sitio web</a>
            </div>

            <a href="{{ url('/') }}">
                <img src="https://cdn.useblocks.io/28299/240511_1924_LEipKRZ.png" alt="Misión Mascota" class="footer-logo">
            </a>
        </div>
    </div>
</body>
</html>
