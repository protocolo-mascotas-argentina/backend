<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso denegado - Misión Mascota</title>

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
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background: linear-gradient(135deg, #3d1728 0%, #3d3317 100%);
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
            color: #ef4444;
            line-height: 1;
            margin-bottom: 1rem;
        }

        @media (prefers-color-scheme: dark) {
            .error-code {
                color: #f87171;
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
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 1rem;
            margin-bottom: 2rem;
            border-radius: 0.5rem;
            text-align: left;
        }

        @media (prefers-color-scheme: dark) {
            .info-box {
                background: #4a5568;
                border-left-color: #f87171;
            }
        }

        .info-box p {
            font-size: 0.875rem;
            margin: 0;
            color: #7f1d1d;
        }

        @media (prefers-color-scheme: dark) {
            .info-box p {
                color: #fecaca;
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
            background: #ef4444;
            color: white;
        }

        .btn-primary:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.4);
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

            <div class="emoji">🚫</div>

            <div class="error-code">403</div>

            <h1>¡Zona restringida!</h1>

            <p>
                No tenés permiso para acceder a esta página.
                Esta área está protegida y requiere permisos especiales.
            </p>

            <div class="info-box">
                <p>
                    <strong>¿Por qué veo esto?</strong> Estás intentando acceder a una página o recurso
                    al que tu cuenta no tiene autorización. Si creés que deberías tener acceso, contactá con un administrador.
                </p>
            </div>

            <div class="nav-links">
                <a href="{{ url('/') }}" class="btn btn-primary">
                    Volver al Inicio
                </a>
                <a href="{{ url()->previous() }}" class="btn btn-secondary">
                    Página Anterior
                </a>
            </div>
        </div>

        <div class="footer">
            ¿Necesitás ayuda? <a href="{{ route('about') }}">Contactanos</a>
        </div>
    </div>
</body>
</html>
