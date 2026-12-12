<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publicar es gratis - Misión Mascota</title>
    <style>
        body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f3f4f6; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; }
        .header { background-color: #555555; padding: 40px 20px; text-align: center; }
        .header img { max-width: 200px; height: auto; }
        .content { padding: 40px 30px; }
        .greeting { font-size: 24px; font-weight: 700; color: #171717; margin-bottom: 20px; }
        .text { font-size: 16px; color: #171717; margin-bottom: 20px; }
        .button-container { text-align: center; margin: 30px 0; }
        .button { display: inline-block; padding: 14px 32px; margin: 6px; background-color: #ea580c; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 16px; }
        .footer { background-color: #555555; padding: 40px 30px; text-align: center; color: #ffffff; }
        .footer-text { font-size: 14px; margin-bottom: 20px; }
        .footer-logo { max-width: 80px; margin-top: 20px; }
        @media only screen and (max-width: 600px) { .content { padding: 30px 20px; } .greeting { font-size: 20px; } }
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
            <div class="greeting">Hola {{ $user->name }},</div>

            @if ($lost)
                <div class="text">
                    Hace unos días nos contaste que perdiste a tu mascota. Si todavía la estás buscando, publicala en <strong>Misión Mascota</strong>: es gratis y la cruzamos todos los días con las mascotas encontradas y avistadas cerca tuyo.
                </div>
                <div class="button-container">
                    <a href="{{ route('lost-dogs.create') }}" class="button">Perdí un perro</a>
                    <a href="{{ route('lost-cats.create') }}" class="button">Perdí un gato</a>
                </div>
            @endif

            @if ($found)
                <div class="text">
                    {{ $lost ? 'También nos' : 'Hace unos días nos' }} contaste que encontraste una mascota. Publicarla es gratis y es la mejor forma de que su familia la encuentre: te avisamos si aparece un caso parecido.
                </div>
                <div class="button-container">
                    <a href="{{ route('found-dogs.create') }}" class="button">Encontré un perro</a>
                    <a href="{{ route('found-cats.create') }}" class="button">Encontré un gato</a>
                </div>
            @endif

            <div class="text">
                Si ya se resolvió, ¡nos alegramos mucho! Podés ignorar este correo. Y si tuviste algún problema con el formulario, respondé este email y te ayudamos.
            </div>
        </div>

        <div style="padding: 0 30px 30px;">
            <x-emails.community-cta />
            <x-emails.donate-cta />
        </div>

        <div class="footer">
            <div class="footer-text">
                Recibiste este correo porque nos contaste en Misión Mascota Argentina que perdiste o encontraste una mascota.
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
