<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>No autorizado - Misión Mascota</title>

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
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background: linear-gradient(135deg, #1e3a5f 0%, #1e4a5f 100%);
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
            color: #3b82f6;
            line-height: 1;
            margin-bottom: 1rem;
        }

        @media (prefers-color-scheme: dark) {
            .error-code {
                color: #60a5fa;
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
            background: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 1rem;
            margin-bottom: 2rem;
            border-radius: 0.5rem;
            text-align: left;
        }

        @media (prefers-color-scheme: dark) {
            .info-box {
                background: #4a5568;
                border-left-color: #60a5fa;
            }
        }

        .info-box p {
            font-size: 0.875rem;
            margin: 0;
            color: #1e3a8a;
        }

        @media (prefers-color-scheme: dark) {
            .info-box p {
                color: #bfdbfe;
            }
        }

        .nav-links {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-top: 2rem;
        }

        @media (min-width: 640px) {
            .nav-links {
                flex-direction: row;
                justify-content: center;
            }
        }

        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 1rem;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: #edf2f7;
            color: #2d3748;
        }

        @media (prefers-color-scheme: dark) {
            .btn-secondary {
                background: #4a5568;
                color: #f7fafc;
            }
        }

        .btn-secondary:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }

        @media (prefers-color-scheme: dark) {
            .btn-secondary:hover {
                background: #718096;
            }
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

            <div class="emoji">🔐</div>

            <div class="error-code">401</div>

            <h1>¡Necesitás identificarte!</h1>

            <p>
                Para acceder a esta página necesitás iniciar sesión.
                Por favor, identificate para continuar.
            </p>

            <div class="info-box">
                <p>
                    <strong>¿Por qué veo esto?</strong> Esta página requiere que inicies sesión con tu cuenta.
                    Si ya tenés una cuenta, por favor ingresá. Si no, podés registrarte de forma gratuita.
                </p>
            </div>

            <div class="nav-links">
                <a href="{{ route('login') }}" class="btn btn-primary">
                    Iniciar Sesión
                </a>
                <a href="{{ url('/') }}" class="btn btn-secondary">
                    Volver al Inicio
                </a>
            </div>
        </div>

        <div class="footer">
            ¿No tenés cuenta? <a href="{{ route('register') }}">Registrate gratis</a>
        </div>
    </div>
</body>
</html>
