<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tus datos de contacto y las coincidencias</title>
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
        <h1>Las coincidencias ya pueden verte</h1>
    </div>

    <div class="content">
        <p>Hola {{ $user->name }},</p>

        <p>
            Elegiste que los datos de contacto de <strong>{{ $petName }}</strong> no se muestren en el aviso. Eso no cambia:
            quien entra a la publicación sigue sin verlos.
        </p>

        <p>
            Lo que cambia es esto: si otra familia tiene un aviso muy parecido al tuyo y alguien de la comunidad confirma
            el parecido, ustedes dos van a poder ver los datos de contacto del otro con un clic, sin esperar a que el equipo
            haga de puente. En una búsqueda, esos días cuentan.
        </p>

        <p class="note">
            Cada vez que una coincidencia vea tus datos te avisamos en la campanita. Si por algún motivo preferís que
            solo te contactemos nosotros, respondé este correo y lo dejamos así.
        </p>

        <p style="text-align: center; margin: 28px 0 8px;">
            <a href="{{ $actionUrl }}" class="button-primary">Ver mi publicación</a>
        </p>
    </div>

    <div class="footer">
        Misión Mascota — para que cada mascota vuelva a casa.
    </div>
</div>
</body>
</html>
