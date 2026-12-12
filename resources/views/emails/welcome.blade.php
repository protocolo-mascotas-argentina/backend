<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenido a Misión Mascota</title>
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
            background-color: #f59e0b;
            color: #ffffff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 16px;
        }
        .info-section {
            background-color: #f9fafb;
            padding: 30px;
            border-radius: 10px;
            margin: 30px 0;
        }
        .info-title {
            font-size: 20px;
            font-weight: 700;
            color: #171717;
            margin-bottom: 20px;
            text-align: center;
        }
        .info-item {
            margin-bottom: 20px;
            padding-left: 30px;
            position: relative;
        }
        .info-item:last-child {
            margin-bottom: 0;
        }
        .info-icon {
            position: absolute;
            left: 0;
            top: 2px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-weight: 700;
            font-size: 12px;
        }
        .icon-lost {
            background-color: #df3328;
        }
        .icon-found {
            background-color: #28df6e;
        }
        .icon-seen {
            background-color: #283edf;
        }
        .info-subtitle {
            font-weight: 700;
            font-size: 16px;
            color: #171717;
            margin-bottom: 5px;
        }
        .info-description {
            font-size: 14px;
            color: #6b7280;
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
            .info-section {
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

        <!-- Hero Banner -->
        <div style="background-color: #f3f4f6; text-align: center; overflow: hidden;">
            <img src="https://cdn.useblocks.io/28299/240511_1924_D38jDt5.png" alt="Bienvenido" style="display: block; width: 100%; max-width: 600px; height: auto; margin: 0 auto;">
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">
                ¡Hola {{ $user->name }}!
            </div>

            <div class="text">
                Gracias por unirte a <strong>Misión Mascota Argentina</strong>, la comunidad que ayuda a reunir mascotas perdidas con sus familias.
            </div>

            <div class="text">
                Para comenzar a usar todas las funcionalidades de la plataforma, por favor verificá tu dirección de correo electrónico:
            </div>

            <!-- Verify Email Button -->
            <div class="button-container">
                <a href="{{ $verificationUrl }}" class="button">
                    VERIFICAR MI EMAIL
                </a>
            </div>

            <!-- Information Section -->
            <div class="info-section">
                <div class="info-title">¿Cómo funciona Misión Mascota?</div>

                <div class="info-item">
                    <div class="info-icon icon-lost">P</div>
                    <div class="info-subtitle">Mascotas Perdidas</div>
                    <div class="info-description">
                        Si perdiste a tu mascota, podés publicar su ficha con fotos y datos para que la comunidad te ayude a encontrarla.
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon icon-found">E</div>
                    <div class="info-subtitle">Mascotas Encontradas</div>
                    <div class="info-description">
                        Si encontraste una mascota extraviada y le estás dando tránsito temporal, publicá su información para buscar a su familia.
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon icon-seen">A</div>
                    <div class="info-subtitle">Mascotas Avistadas</div>
                    <div class="info-description">
                        Si viste una mascota suelta pero no pudiste retenerla, reportá el avistamiento con ubicación y foto para alertar a su familia.
                    </div>
                </div>
            </div>

            <div class="text">
                Nuestro sistema de búsqueda inteligente compara automáticamente las mascotas perdidas y encontradas para encontrar posibles coincidencias.
            </div>

            <div class="text">
                Una vez que verifiques tu email, podrás acceder al sitio y crear publicaciones desde tu panel de usuario.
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
