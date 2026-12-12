<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vinculamos tus publicaciones - Misión Mascota</title>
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
        .posts-list {
            margin: 15px 0;
            padding-left: 20px;
        }
        .posts-list li {
            margin-bottom: 8px;
            font-size: 14px;
            color: #166534;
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
            .help-section {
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
                Detectamos que tenías publicaciones en <strong>Misión Mascota Argentina</strong> que fueron creadas con tu dirección de correo electrónico antes de que te registraras.
            </div>

            <div class="text">
                Las vinculamos automáticamente a tu cuenta para que puedas gestionarlas desde tu perfil.
            </div>

            <!-- Linked Posts Section -->
            <div class="help-section">
                <div class="help-title">Publicaciones vinculadas</div>
                <ul class="posts-list">
                    @foreach ($linkedPosts as $post)
                        <li>
                            <strong>{{ $post->pet_name }}</strong>
                            —
                            @if ($post instanceof \App\Models\LostPet)
                                Mascota perdida
                            @else
                                Mascota encontrada
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Button -->
            <div class="button-container">
                <a href="{{ url('/') }}" class="button">
                    IR A MI CUENTA
                </a>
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
