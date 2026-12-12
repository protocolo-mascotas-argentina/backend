<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Servicio no disponible en tu región - Misión Mascota</title>

    <!-- Dark mode detection -->
    <script @cspNonce>
        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        }
    </script>

    <style @cspNonce>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background: linear-gradient(135deg, #1a1e3d 0%, #2d1b3d 100%);
            }
        }

        .container {
            text-align: center;
            max-width: 600px;
            width: 100%;
        }

        .card {
            background: white;
            border-radius: 1rem;
            padding: 3rem 2rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        @media (prefers-color-scheme: dark) {
            .card {
                background: #2d3748;
            }
        }

        .logo {
            width: 120px;
            height: 120px;
            margin: 0 auto 2rem;
        }

        .error-code {
            font-size: 6rem;
            font-weight: 800;
            color: #8b5cf6;
            line-height: 1;
            margin-bottom: 1rem;
        }

        @media (prefers-color-scheme: dark) {
            .error-code {
                color: #a78bfa;
            }
        }

        .emoji {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: #1a202c;
            margin-bottom: 1rem;
        }

        @media (prefers-color-scheme: dark) {
            h1 {
                color: #f7fafc;
            }
        }

        p {
            font-size: 1.125rem;
            color: #4a5568;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        @media (prefers-color-scheme: dark) {
            p {
                color: #cbd5e0;
            }
        }

        .info-box {
            background: #ede9fe;
            border-left: 4px solid #8b5cf6;
            padding: 1rem;
            margin-bottom: 2rem;
            border-radius: 0.5rem;
            text-align: left;
        }

        @media (prefers-color-scheme: dark) {
            .info-box {
                background: #4a5568;
                border-left-color: #a78bfa;
            }
        }

        .info-box p {
            font-size: 0.875rem;
            margin: 0;
            color: #4c1d95;
        }

        .info-box p + p {
            margin-top: 0.75rem;
        }

        @media (prefers-color-scheme: dark) {
            .info-box p {
                color: #ddd6fe;
            }
        }

        .info-box strong {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .footer {
            margin-top: 2rem;
            font-size: 0.875rem;
            color: white;
            opacity: 0.9;
        }

        .footer a {
            color: white;
            text-decoration: underline;
        }

        @media (max-width: 640px) {
            .error-code {
                font-size: 4rem;
            }

            h1 {
                font-size: 1.5rem;
            }

            p {
                font-size: 1rem;
            }

            .card {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <img src="/img/logo/misionmascota-logo-landing.png" alt="Misión Mascota" class="logo">

            <div class="emoji">🌍</div>

            <div class="error-code">451</div>

            <h1>Acceso no disponible en tu región</h1>

            <p>
                Misión Mascota está actualmente disponible solo para usuarios en Argentina.
            </p>

            <div class="info-box">
                <p>
                    <strong>¿Por qué veo esto?</strong>
                    Este servicio está diseñado específicamente para ayudar a reunir mascotas perdidas con sus familias en Territorio Argentino.
                </p>
                <p>
                    Si te encontrás en una región permitida y ves este mensaje, podría deberse a tu servicio VPN o configuración de red. Si necesitás acceso desde otra ubicación, por favor contactanos.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
