<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Primary Meta Tags -->
    <title>Reporte Anual {{ $year }} - Misión Mascota</title>
    <meta name="title" content="Reporte Anual {{ $year }} - Misión Mascota">
    <meta name="description" content="Reporte anual {{ $year }} de Misión Mascota: estadísticas de reencuentro de mascotas, comunidad, y el impacto de nuestra plataforma en Argentina.">
    <meta name="keywords" content="mascotas perdidas, mascotas encontradas, reencuentro de mascotas, estadísticas {{ $year }}, reporte anual, Misión Mascota">
    <meta name="author" content="Misión Mascota">
    <meta name="robots" content="index, follow">

    <!-- Canonical URL -->
    <link rel="canonical" href="{{ route('yearly-report.public', $year) }}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ route('yearly-report.public', $year) }}">
    <meta property="og:title" content="Reporte Anual {{ $year }} - Misión Mascota">
    <meta property="og:description" content="Conocé el impacto de Misión Mascota en {{ $year }}: publicaciones, estadísticas de la comunidad y logros del año.">
    <meta property="og:image" content="{{ asset('storage/site/opengraph/reporte-anual.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="es_AR">
    <meta property="og:site_name" content="Misión Mascota">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ route('yearly-report.public', $year) }}">
    <meta name="twitter:title" content="Reporte Anual {{ $year }} - Misión Mascota">
    <meta name="twitter:description" content="Conocé el impacto de Misión Mascota en {{ $year }}: publicaciones, estadísticas de la comunidad y logros del año.">
    <meta name="twitter:image" content="{{ asset('storage/site/opengraph/reporte-anual.png') }}">

    <!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@type": "Report",
      "name": "Reporte Anual {{ $year }} - Misión Mascota",
      "description": "Reporte anual con estadísticas de reencuentro de mascotas y el impacto de la plataforma Misión Mascota",
      "datePublished": "{{ $year }}-12-31",
      "author": {
        "@type": "Organization",
        "name": "Misión Mascota",
        "url": "{{ url('/') }}"
      },
      "publisher": {
        "@type": "Organization",
        "name": "Misión Mascota",
        "url": "{{ url('/') }}",
        "logo": {
          "@type": "ImageObject",
          "url": "{{ asset('storage/site/opengraph/reporte-anual.png') }}"
        }
      },
      "about": {
        "@type": "Thing",
        "name": "reencuentro de mascotas en Argentina"
      }
    }
    </script>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Styles -->
    <style @cspNonce>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }

        .top-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .top-bar h1 {
            margin: 0 0 10px 0;
            font-size: 1.8em;
        }

        .top-bar p {
            margin: 5px 0;
            opacity: 0.95;
        }

        .actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .btn-secondary:hover {
            background: rgba(255,255,255,0.3);
        }

        .share-buttons {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .share-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 15px;
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9em;
            transition: all 0.3s;
        }

        .share-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .report-content {
            max-width: 100%;
        }

        @media print {
            .top-bar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation Bar -->
    <div class="top-bar">
        <h1>📊 Reporte Anual {{ $year }}</h1>
        <p>Misión Mascota - Plataforma de reencuentro de Mascotas</p>

        <div class="actions">
            <a href="{{ url('/') }}" class="btn">
                🏠 Volver al sitio
            </a>

            @if($pdfExists)
            <a href="{{ route('admin.yearly-report.download', "yearly-balance-{$year}.pdf") }}" class="btn" download>
                📥 Descargar PDF
            </a>
            @endif

            <a href="#" data-print class="btn btn-secondary">
                🖨️ Imprimir
            </a>
        </div>

        <!-- Social Sharing Buttons -->
        <div class="share-buttons">
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('yearly-report.public', $year)) }}"
               target="_blank"
               rel="noopener noreferrer"
               class="share-btn">
                📘 Compartir en Facebook
            </a>

            <a href="https://twitter.com/intent/tweet?text={{ urlencode("Reporte Anual $year - Misión Mascota") }}&url={{ urlencode(route('yearly-report.public', $year)) }}"
               target="_blank"
               rel="noopener noreferrer"
               class="share-btn">
                🐦 Compartir en Twitter
            </a>

            <a href="https://api.whatsapp.com/send?text={{ urlencode("Reporte Anual $year - Misión Mascota: " . route('yearly-report.public', $year)) }}"
               target="_blank"
               rel="noopener noreferrer"
               class="share-btn">
                💬 Compartir en WhatsApp
            </a>
        </div>
    </div>

    <!-- Report Content -->
    <div class="report-content">
        {!! $htmlContent !!}
    </div>

    <!-- Analytics / Tracking (if needed) -->
    @if(config('services.analytics.enabled'))
    <!-- Google Analytics or other tracking code -->
    @endif
    <script @cspNonce>
        document.querySelector('[data-print]')?.addEventListener('click', function (event) {
            event.preventDefault();
            window.print();
        });
    </script>
</body>
</html>
