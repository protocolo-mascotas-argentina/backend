<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="{{ $liveFollowup ? '#f3f4f6' : '#667eea' }}">

    <!-- SEO Meta Tags -->
    <title>¿Viste una mascota en la calle? ¡Ayudá a que vuelva a casa! | Misión Mascota</title>
    <meta name="description" content="Reportá en 1 minuto una mascota que viste en la calle. Tu avistamiento puede reunir a una familia. Sacá una foto, marcá el lugar y listo. ¡Gratuito y simple!">
    <meta name="keywords" content="mascota perdida, perro perdido, gato perdido, avistamiento mascota, reportar mascota, mascota en la calle, Argentina">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url('/avistaje') }}">

    <!-- Open Graph / WhatsApp / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/avistaje') }}">
    <meta property="og:title" content="¿Viste una mascota perdida? Ayudá a que vuelva a casa">
    <meta property="og:description" content="Reportá en 1 minuto el avistamiento. Sacá una foto, marcá dónde la viste y listo. Tu reporte puede reunir a una familia con su compañero. ¡Es gratis!">
    <meta property="og:image" content="{{ asset('/storage/site/opengraph/formulario-ma.jpg') }}">
    <meta property="og:image:width" content="512">
    <meta property="og:image:height" content="512">
    <meta property="og:locale" content="es_AR">
    <meta property="og:site_name" content="Misión Mascota">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url('/avistaje') }}">
    <meta name="twitter:title" content="¿Viste una mascota perdida? Ayudá a que vuelva a casa">
    <meta name="twitter:description" content="Reportá en 1 minuto el avistamiento. Tu reporte puede reunir a una familia con su compañero. ¡Es gratis!">
    <meta name="twitter:image" content="{{ asset('/storage/site/opengraph/formulario-ma.jpg') }}">

    <!-- WhatsApp Specific -->
    <meta property="og:image:alt" content="Misión Mascota - Reportá mascotas vistas en la calle">

    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "WebPage",
        "name": "Reportar Avistamiento de Mascota",
        "description": "Reportá en 1 minuto una mascota que viste en la calle. Tu avistamiento puede reunir a una familia.",
        "url": "{{ url('/avistaje') }}",
        "inLanguage": "es-AR",
        "isPartOf": {
            "@type": "WebSite",
            "@id": "{{ url('/') }}",
            "name": "Misión Mascota",
            "description": "Plataforma de reunificación de mascotas perdidas en Argentina"
        },
        "provider": {
            "@type": "Organization",
            "name": "Misión Mascota",
            "url": "{{ url('/') }}"
        },
        "potentialAction": {
            "@type": "CreateAction",
            "name": "Reportar avistamiento de mascota",
            "description": "Permite a usuarios reportar mascotas vistas en la calle para ayudar a reunirlas con sus familias",
            "target": {
                "@type": "EntryPoint",
                "urlTemplate": "{{ url('/avistaje') }}",
                "actionPlatform": [
                    "http://schema.org/DesktopWebPlatform",
                    "http://schema.org/MobileWebPlatform"
                ]
            }
        }
    }
    </script>

    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="/android-icon-192x192.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Google Maps API -->
    <script @cspNonce src="https://maps.googleapis.com/maps/api/js?key={{ $googleMapsApiKey }}" defer></script>

    <!-- EXIF.js for metadata extraction -->
    <script @cspNonce src="https://cdn.jsdelivr.net/npm/exif-js"></script>

    <style @cspNonce>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, sans-serif;
        }

        .pwa-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 1rem;
        }

        .card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 1rem;
        }

        .photo-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 0.5rem;
            margin: 0.5rem 0;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
            margin: 1rem 0;
        }

        .photo-item {
            position: relative;
        }

        .remove-photo {
            position: absolute;
            top: 0.25rem;
            right: 0.25rem;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 50%;
            width: 2rem;
            height: 2rem;
            cursor: pointer;
            font-size: 1.2rem;
            line-height: 1;
        }

        .camera-btn {
            background: #f97316;
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 0.5rem;
            width: 100%;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            margin: 0.5rem 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
        }

        .camera-btn:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .camera-btn:active {
            transform: scale(0.98);
        }

        .submit-btn {
            background: #10b981;
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 0.5rem;
            width: 100%;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 1rem;
        }

        .submit-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .submit-btn.is-incomplete {
            background: #9ca3af;
        }

        .card.has-error {
            box-shadow: 0 0 0 3px #ef4444, 0 10px 30px rgba(0,0,0,0.2);
        }

        .field-error {
            display: none;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            margin-top: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .field-error.visible {
            display: block;
        }

        textarea.invalid,
        .visual-picker.invalid {
            outline: 2px solid #ef4444;
            outline-offset: 2px;
            border-radius: 0.5rem;
        }

        .locality-nudge {
            background: #fffbeb;
            border: 1px solid #fcd34d;
            color: #92400e;
            border-radius: 0.5rem;
            padding: 0.6rem 0.75rem;
            margin: 0.5rem 0;
            font-size: 0.85rem;
        }

        .locality-nudge.ok {
            background: #f0fdf4;
            border-color: #86efac;
            color: #166534;
        }

        .locality-nudge.warn {
            background: #fef3c7;
            border-color: #f59e0b;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.3);
        }

        .missing-summary {
            display: none;
            background: #fff;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            margin-top: 0.75rem;
            color: #374151;
            font-size: 0.9rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .missing-summary.visible {
            display: block;
        }

        .missing-summary ul {
            margin: 0.35rem 0 0;
            padding-left: 1.25rem;
        }

        .missing-summary button {
            background: none;
            border: none;
            padding: 0;
            color: #4f46e5;
            text-decoration: underline;
            font-size: 0.9rem;
            cursor: pointer;
            text-align: left;
        }

        .missing-summary.alert {
            border: 2px solid #ef4444;
        }

        .gps-status {
            background: #eff6ff;
            border: 1px solid #3b82f6;
            border-radius: 0.5rem;
            padding: 0.75rem;
            margin: 0.5rem 0;
            font-size: 0.9rem;
        }

        .gps-loading {
            color: #f59e0b;
        }

        .gps-success {
            color: #10b981;
        }

        .gps-error {
            background: #fef2f2;
            border-color: #ef4444;
            color: #dc2626;
        }

        textarea, select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            font-size: 1rem;
            margin: 0.5rem 0;
        }

        label {
            font-weight: 600;
            color: #374151;
            display: block;
            margin-top: 1rem;
        }

        .required {
            color: #ef4444;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 1rem;
        }

        .header h1 {
            font-size: 1.75rem;
            margin: 0.5rem 0;
            font-weight: bold;
        }

        .header p {
            font-size: 1rem;
            opacity: 0.9;
        }

        .install-prompt {
            background: #fef3c7;
            border: 2px solid #f59e0b;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
            display: none;
        }

        .install-btn {
            background: #f59e0b;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 0.5rem;
        }

        #map {
            width: 100%;
            height: 300px;
            border-radius: 0.5rem;
            margin: 1rem 0;
            display: none;
        }

        .map-visible {
            display: block !important;
        }

        .map-hint {
            font-size: 0.85rem;
            color: #6b7280;
            margin: 0.5rem 0;
            text-align: center;
        }

        .map-controls {
            display: none;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            margin-top: 0.75rem;
        }

        .map-controls.visible {
            display: grid;
        }

        .map-zoom-btn {
            background: white;
            border: 2px solid #3b82f6;
            color: #3b82f6;
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .map-zoom-btn:hover {
            background: #3b82f6;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .map-zoom-btn:active {
            transform: translateY(0);
        }

        .map-zoom-btn svg {
            width: 1.25rem;
            height: 1.25rem;
        }

        .zoom-level-indicator {
            display: none;
            text-align: center;
            padding: 0.5rem;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border-radius: 0.5rem;
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: #1e40af;
            font-weight: 600;
        }

        .zoom-level-indicator.visible {
            display: block;
        }

        /* Google Maps marker styles are handled by the API */

        .recenter-btn {
            background: white;
            border: 2px solid #ef4444;
            color: #ef4444;
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .recenter-btn.visible {
            display: flex;
        }

        .recenter-btn:hover {
            background: #ef4444;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .recenter-btn svg {
            width: 1.25rem;
            height: 1.25rem;
        }

        .tips-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-left: 4px solid #f59e0b;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .tip-content {
            display: flex;
            align-items: start;
            gap: 0.75rem;
            opacity: 0;
            transition: opacity 0.5s ease-in-out;
            position: absolute;
            width: calc(100% - 2rem);
            top: 0;
            left: 0;
            padding: 0 1rem;
        }

        .tip-content.active {
            opacity: 1;
        }

        .tip-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .tip-text {
            flex: 1;
        }

        .tip-text strong {
            display: block;
            color: #92400e;
            margin-bottom: 0.25rem;
            font-size: 0.95rem;
        }

        .tip-text p {
            margin: 0;
            color: #78350f;
            font-size: 0.875rem;
            line-height: 1.4;
        }

        .tips-container {
            position: relative;
            height: 110px;
            overflow: hidden;
        }

        /* Visual Pickers */
        .visual-picker {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin: 0.75rem 0;
        }

        .visual-picker.three-columns {
            grid-template-columns: repeat(3, 1fr);
        }

        .picker-option {
            position: relative;
        }

        .picker-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .picker-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.25rem 0.75rem;
            border: 2px solid #d1d5db;
            border-radius: 0.75rem;
            cursor: pointer;
            transition: all 0.2s ease;
            background: white;
            min-height: 100px;
        }

        .picker-label:active {
            transform: scale(0.97);
        }

        .picker-option input[type="radio"]:checked + .picker-label {
            border-color: #10b981;
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .picker-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            transition: transform 0.2s ease;
        }

        .picker-option input[type="radio"]:checked + .picker-label .picker-icon {
            transform: scale(1.15);
        }

        .picker-text {
            font-weight: 600;
            font-size: 0.95rem;
            color: #374151;
            text-align: center;
        }

        .picker-option input[type="radio"]:checked + .picker-label .picker-text {
            color: #059669;
        }

        /* Progress Bar */
        .progress-container {
            background: white;
            border-radius: 1rem;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .progress-title {
            font-weight: 600;
            color: #374151;
            font-size: 0.95rem;
        }

        .progress-percentage {
            font-weight: 700;
            color: #667eea;
            font-size: 1.1rem;
        }

        .progress-bar-bg {
            background: #e5e7eb;
            height: 8px;
            border-radius: 999px;
            overflow: hidden;
            position: relative;
        }

        .progress-bar-fill {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            height: 100%;
            width: 0%;
            border-radius: 999px;
            transition: width 0.4s ease-out;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.4);
        }

        .progress-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.35rem;
            margin-top: 0.75rem;
        }

        .progress-step {
            text-align: center;
            font-size: 0.7rem;
            color: #9ca3af;
            padding: 0.4rem 0.25rem;
            border-radius: 0.5rem;
            background: #f9fafb;
            transition: all 0.3s ease;
        }

        .progress-step.completed {
            color: #059669;
            background: #ecfdf5;
            font-weight: 600;
        }

        .progress-step-icon {
            font-size: 1.1rem;
            display: block;
            margin-bottom: 0.2rem;
        }

        /* Upload Progress Overlay */
        .upload-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.85);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .upload-overlay.active {
            display: flex;
        }

        .upload-progress-card {
            background: white;
            border-radius: 1.5rem;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .upload-icon {
            text-align: center;
            font-size: 4rem;
            margin-bottom: 1rem;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .upload-title {
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .upload-subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }

        .upload-progress-bar-bg {
            background: #e5e7eb;
            height: 12px;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 1rem;
        }

        .upload-progress-bar-fill {
            background: linear-gradient(90deg, #10b981 0%, #059669 100%);
            height: 100%;
            width: 0%;
            border-radius: 999px;
            transition: width 0.3s ease;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.4);
        }

        .upload-percentage {
            text-align: center;
            font-size: 2rem;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 0.5rem;
        }

        .upload-status {
            text-align: center;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .upload-completion-time {
            text-align: center;
            margin-top: 1rem;
            padding: 0.75rem;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 0.5rem;
            border: 1px solid #86efac;
        }

        .upload-completion-time-text {
            color: #166534;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .upload-completion-time-value {
            color: #15803d;
            font-size: 1rem;
            font-weight: 700;
            margin-top: 0.25rem;
        }

        .upload-tips {
            margin-top: 1.5rem;
            padding: 1rem;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 0.75rem;
            border-left: 4px solid #f59e0b;
        }

        .upload-tip-content {
            display: flex;
            align-items: start;
            gap: 0.75rem;
            opacity: 0;
            transition: opacity 0.6s ease-in-out;
            position: absolute;
            width: calc(100% - 2rem);
            top: 0;
            left: 0;
        }

        .upload-tip-content.active {
            opacity: 1;
        }

        .upload-tip-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .upload-tip-text {
            flex: 1;
            color: #78350f;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .upload-tips-container {
            position: relative;
            height: 85px;
            overflow: hidden;
        }

        /* Time Slider */
        .time-slider-container {
            margin: 1.5rem 0;
        }

        .time-display {
            text-align: center;
            padding: 1.5rem;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 0.75rem;
            border: 2px solid #22c55e;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .time-absolute {
            font-size: 1.25rem;
            font-weight: 700;
            color: #166534;
            margin-bottom: 0.5rem;
            transition: color 0.3s ease;
        }

        .time-relative {
            font-size: 1rem;
            color: #15803d;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .time-freshness-indicator {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-top: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            transition: all 0.3s ease;
        }

        .time-slider {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: linear-gradient(to right, #22c55e 0%, #84cc16 17%, #eab308 33%, #f97316 50%, #ef4444 67%, #dc2626 100%);
            outline: none;
            -webkit-appearance: none;
            appearance: none;
            --thumb-color: #22c55e;
        }

        .time-slider::-webkit-slider-runnable-track {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: linear-gradient(to right, #22c55e 0%, #84cc16 17%, #eab308 33%, #f97316 50%, #ef4444 67%, #dc2626 100%);
        }

        .time-slider::-moz-range-track {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: linear-gradient(to right, #22c55e 0%, #84cc16 17%, #eab308 33%, #f97316 50%, #ef4444 67%, #dc2626 100%);
        }

        .time-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #ffffff;
            cursor: pointer;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.3);
            border: 3px solid var(--thumb-color, #22c55e);
            transition: border-color 0.3s ease;
        }

        .time-slider::-moz-range-thumb {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #ffffff;
            cursor: pointer;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.3);
            border: 3px solid var(--thumb-color, #22c55e);
            transition: border-color 0.3s ease;
        }

        .time-slider::-webkit-slider-thumb:active {
            transform: scale(1.2);
        }

        .time-slider::-moz-range-thumb:active {
            transform: scale(1.2);
        }

        .time-marks {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
            font-size: 0.75rem;
            color: #6b7280;
        }

        .time-hint {
            text-align: center;
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 0.5rem;
        }

        .retention-card {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #f59e0b;
        }

        .toggle-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin: 1rem 0;
        }

        .toggle-label-text {
            flex: 1;
            font-weight: 600;
            color: #78350f;
            font-size: 1rem;
        }

        .toggle-switch {
            position: relative;
            width: 60px;
            height: 34px;
            flex-shrink: 0;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #cbd5e1;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 34px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .toggle-switch input:checked + .toggle-slider {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2);
        }

        .toggle-switch input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }

        .toggle-switch input:focus + .toggle-slider {
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.3);
        }

        .urgency-card .toggle-switch {
            flex-shrink: 0;
        }

        .holder-fields {
            margin-top: 1rem;
            padding: 1rem;
            background: #ffffff;
            border-radius: 0.75rem;
            color: #374151;
        }

        .holder-fields[hidden] {
            display: none;
        }

        .holder-fields .holder-intro {
            margin: 0 0 0.75rem;
            font-size: 0.85rem;
            color: #4b5563;
        }

        .holder-fields input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            font-size: 1rem;
            margin-bottom: 0.5rem;
            box-sizing: border-box;
        }

        .holder-fields input.invalid {
            border-color: #ef4444;
            outline: 2px solid #ef4444;
        }

        .urgency-card,
        .urgency-card h2,
        .urgency-card h2 .qs-icon,
        .urgency-card .story-intro,
        .urgency-card .toggle-label-text,
        .urgency-card .toggle-slider {
            transition: background-color 1.2s ease, border-color 1.2s ease, color 1.2s ease;
        }

        .urgency-card.is-urgent {
            background-color: #e65050;
            border-color: #e65050;
        }

        body .card.urgency-card.is-urgent h2,
        body .card.urgency-card.is-urgent h2 .qs-icon,
        body .card.urgency-card.is-urgent .story-intro,
        body .card.urgency-card.is-urgent .toggle-label-text {
            color: #ffffff;
        }

        .urgency-card.is-urgent .toggle-switch input + .toggle-slider {
            background-color: rgba(255, 255, 255, 0.35);
        }

        .urgency-card.is-urgent .toggle-switch input:checked + .toggle-slider {
            background: #ffffff;
            box-shadow: none;
        }

        .urgency-card.is-urgent .toggle-switch input:checked + .toggle-slider:before {
            background-color: #e65050;
        }

        @media (prefers-reduced-motion: reduce) {
            .urgency-card,
            .urgency-card h2,
            .urgency-card .story-intro,
            .urgency-card .toggle-label-text,
            .urgency-card .toggle-slider {
                transition: none;
            }
        }

        .urgency-card .toggle-label-text {
            padding-right: 0.75rem;
        }

        .story-intro {
            color: #374151;
            font-size: 0.9rem;
            margin: 0.25rem 0 0.5rem;
        }

        .story-questions {
            margin: 0 0 0.75rem;
            padding: 0.75rem 0.75rem 0.75rem 2rem;
            list-style: decimal;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            color: #4b5563;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .story-questions li + li {
            margin-top: 0.35rem;
        }

        .story-questions strong {
            color: #111827;
        }

        .story-questions li::marker {
            color: #f97316;
            font-weight: 700;
        }

        .qs-icon {
            width: 1em;
            height: 1em;
            display: inline-block;
            vertical-align: -0.125em;
            flex-shrink: 0;
        }

        /* Brand palette (live follow-up switch on): orange for the action, grays for the rest. */
        body.mm-v2 {
            --mm-brand: #f97316;
            --mm-brand-strong: #ea580c;
            --mm-brand-soft: #fff7ed;
            --mm-ink: #111827;
            --mm-text: #374151;
            --mm-muted: #6b7280;
            --mm-line: #e5e7eb;
            --mm-surface: #f9fafb;
            background: #f3f4f6;
            color: var(--mm-text);
        }
        body.mm-v2 .header { color: var(--mm-ink); }
        body.mm-v2 .header p { color: var(--mm-muted); opacity: 1; }
        body.mm-v2 .card,
        body.mm-v2 .progress-container {
            box-shadow: none;
            border: 1px solid var(--mm-line);
            border-radius: 1rem;
        }
        body.mm-v2 .card h2 { color: var(--mm-ink); }
        body.mm-v2 .camera-btn {
            background: #fff !important;
            color: var(--mm-ink) !important;
            border: 1px solid var(--mm-line) !important;
            box-shadow: none !important;
        }
        body.mm-v2 .camera-btn:hover { background: var(--mm-surface) !important; transform: none; }
        body.mm-v2 .submit-btn { background: var(--mm-brand); box-shadow: none; }
        body.mm-v2 .submit-btn:hover:not(:disabled) { background: var(--mm-brand-strong); }
        body.mm-v2 .submit-btn.is-incomplete { background: #d1d5db; color: var(--mm-text); }
        body.mm-v2 .picker-label { border: 1px solid var(--mm-line); }
        body.mm-v2 .picker-option input[type="radio"]:checked + .picker-label {
            border-color: var(--mm-brand);
            background: var(--mm-brand-soft);
            box-shadow: 0 0 0 1px var(--mm-brand);
        }
        body.mm-v2 .picker-option input[type="radio"]:checked + .picker-label .picker-text { color: var(--mm-brand-strong); }
        body.mm-v2 .progress-percentage { color: var(--mm-brand-strong); }
        body.mm-v2 .picker-icon { color: var(--mm-muted); }
        body.mm-v2 .picker-option input[type="radio"]:checked + .picker-label .picker-icon { color: var(--mm-brand); }
        body.mm-v2 .tip-icon,
        body.mm-v2 .upload-tip-icon,
        body.mm-v2 .upload-icon { color: var(--mm-brand); }
        body.mm-v2 .card h2 .qs-icon { color: var(--mm-brand); }
        body.mm-v2 .progress-bar-fill { background: var(--mm-brand); box-shadow: none; }
        body.mm-v2 .progress-step.completed { color: var(--mm-ink); background: var(--mm-surface); }
        body.mm-v2 .tips-box,
        body.mm-v2 .upload-tips,
        body.mm-v2 .retention-card,
        body.mm-v2 .install-prompt {
            background: #fff;
            border: 1px solid var(--mm-line);
            border-left: 3px solid var(--mm-brand);
            box-shadow: none;
        }
        body.mm-v2 .tip-text strong,
        body.mm-v2 .upload-tip-text,
        body.mm-v2 .retention-card p { color: var(--mm-ink) !important; }
        body.mm-v2 .tip-text p { color: var(--mm-muted); }
        body.mm-v2 .install-btn { background: var(--mm-ink); }
        body.mm-v2 .gps-status {
            background: var(--mm-surface) !important;
            border-color: var(--mm-line) !important;
            color: var(--mm-text) !important;
        }
        body.mm-v2 .gps-success { color: #15803d; }
        body.mm-v2 .locality-nudge { background: var(--mm-surface); border-color: var(--mm-line); color: var(--mm-text); }
        body.mm-v2 .locality-nudge.ok { background: var(--mm-surface); border-color: var(--mm-line); color: #15803d; }
        body.mm-v2 .locality-nudge.warn { background: var(--mm-brand-soft); border-color: var(--mm-brand); box-shadow: none; color: var(--mm-ink); }
        body.mm-v2 .map-zoom-btn,
        body.mm-v2 .recenter-btn {
            border: 1px solid var(--mm-line);
            color: var(--mm-ink);
            background: #fff;
        }
        body.mm-v2 .map-zoom-btn:hover,
        body.mm-v2 .recenter-btn:hover { background: var(--mm-surface); color: var(--mm-ink); box-shadow: none; }
        body.mm-v2 .zoom-level-indicator { background: var(--mm-surface); color: var(--mm-ink); }
        body.mm-v2 .time-display {
            background: var(--mm-surface) !important;
            border-color: var(--mm-line) !important;
        }
        body.mm-v2 .time-absolute { color: var(--mm-ink) !important; }
        body.mm-v2 .time-relative { color: var(--mm-muted) !important; }
        body.mm-v2 .time-freshness-indicator { background: #fff !important; color: var(--mm-text) !important; border: 1px solid var(--mm-line); }
        body.mm-v2 .time-slider,
        body.mm-v2 .time-slider::-webkit-slider-runnable-track,
        body.mm-v2 .time-slider::-moz-range-track { background: var(--mm-line); }
        body.mm-v2 .time-slider { --thumb-color: var(--mm-brand) !important; }
        body.mm-v2 .time-slider::-webkit-slider-thumb { border-color: var(--mm-brand); }
        body.mm-v2 .time-slider::-moz-range-thumb { border-color: var(--mm-brand); }
        body.mm-v2 .toggle-label-text { color: var(--mm-ink); }
        body.mm-v2 .toggle-switch input:checked + .toggle-slider { background: var(--mm-brand); box-shadow: none; }
        body.mm-v2 .toggle-switch input:focus + .toggle-slider { box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.25); }
        body.mm-v2 .upload-progress-bar-fill { background: var(--mm-brand); box-shadow: none; }
        body.mm-v2 .upload-percentage { color: var(--mm-brand-strong); }
        body.mm-v2 .upload-completion-time { background: var(--mm-surface); border-color: var(--mm-line); }
        body.mm-v2 .upload-completion-time-text,
        body.mm-v2 .upload-completion-time-value { color: var(--mm-ink); }
    </style>
</head>
<body @class(['mm-v2' => $liveFollowup])>
    <div class="pwa-container">
        <div class="header">
            <h1>Veo una mascota suelta</h1>
            <p>Ayudala a volver con su familia donde sea que estés en Argentina</p>
        </div>

        <x-quick-sighting-reward-banner class="mb-4" :plain="$liveFollowup" />

        <!-- Progress Bar -->
        <div class="progress-container">
            <div class="progress-header">
                <span class="progress-title">Pasos</span>
                <span class="progress-percentage" id="progressPercentage">0%</span>
            </div>
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" id="progressBarFill"></div>
            </div>
            <div class="progress-steps">
                <div class="progress-step" id="step-photos">
                    <span class="progress-step-icon"><x-quick-sighting.icon name="camera" /></span>
                    <span>Fotos</span>
                </div>
                <div class="progress-step" id="step-location">
                    <span class="progress-step-icon"><x-quick-sighting.icon name="pin" /></span>
                    <span>Ubicación</span>
                </div>
                <div class="progress-step completed" id="step-time">
                    <span class="progress-step-icon"><x-quick-sighting.icon name="clock" /></span>
                    <span>Fecha</span>
                </div>
                <div class="progress-step" id="step-details">
                    <span class="progress-step-icon"><x-quick-sighting.icon name="paw" /></span>
                    <span>Detalles</span>
                </div>
            </div>
        </div>

        <div id="installPrompt" class="install-prompt">
            <strong><x-quick-sighting.icon name="bulb" /> ¡Instalá un icono!</strong>
            <p>Agregá este acceso directo a tu pantalla de inicio para reportar más rápido.</p>
            <button id="installBtn" class="install-btn">Instalar</button>
        </div>

        <!-- Browser-specific instructions -->
        <div id="browserInstallInstructions" class="install-prompt" style="display: none;">
            <strong><x-quick-sighting.icon name="bulb" /> ¡Instalá un icono!</strong>
            <p id="browserInstructionText"></p>
        </div>

        <!-- Tips Box -->
        <div class="tips-box">
            <div class="tips-container" id="tipsContainer">
                <div class="tip-content active" data-tip="0">
                    <div class="tip-icon"><x-quick-sighting.icon name="pin" /></div>
                    <div class="tip-text">
                        <strong>Ubicación precisa</strong>
                        <p>Cuanto más exacta sea la ubicación, más fácil será encontrar a la mascota. Podés mover el pin en el mapa.</p>
                    </div>
                </div>
                <div class="tip-content" data-tip="1">
                    <div class="tip-icon"><x-quick-sighting.icon name="camera" /></div>
                    <div class="tip-text">
                        <strong>Varias fotos ayudan</strong>
                        <p>Sacá fotos desde distintos ángulos. Mostrá el color, manchas, collar y cualquier señal particular.</p>
                    </div>
                </div>
                <div class="tip-content" data-tip="2">
                    <div class="tip-icon"><x-quick-sighting.icon name="eye" /></div>
                    <div class="tip-text">
                        <strong>Detalles que suman</strong>
                        <p>Describí el color del pelaje, si tiene collar, chapita, manchas o alguna característica que la haga única.</p>
                    </div>
                </div>
                <div class="tip-content" data-tip="3">
                    <div class="tip-icon"><x-quick-sighting.icon name="clock" /></div>
                    <div class="tip-text">
                        <strong>Cada minuto cuenta</strong>
                        <p>Reportá lo antes posible. Mientras más fresca sea la información, más chances de que la familia la encuentre.</p>
                    </div>
                </div>
                <div class="tip-content" data-tip="4">
                    <div class="tip-icon"><x-quick-sighting.icon name="heart" /></div>
                    <div class="tip-text">
                        <strong>Gracias por ayudar</strong>
                        <p>Tu reporte puede hacer la diferencia para una familia que está buscando a su compañero. ¡Sos increíble!</p>
                    </div>
                </div>
            </div>
        </div>

        <form id="quickSightingForm" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="event_id" value="{{ $eventId }}">
            <input type="hidden" name="gps_latitude" id="gps_latitude">
            <input type="hidden" name="gps_longitude" id="gps_longitude">
            <input type="hidden" name="gps_accuracy" id="gps_accuracy">
            <input type="hidden" name="form_completion_time" id="formCompletionTime">
            <input type="hidden" name="photos_exif_data" id="photosExifData">

            <div class="card" id="photosCard">
                <h2 style="margin-top: 0; font-size: 1.25rem;"><x-quick-sighting.icon name="camera" /> Fotos</h2>
                <p style="color: #6b7280; font-size: 0.9rem;">Sacá o elegí <strong>entre 2 y 5 fotos</strong> bien claras, desde distintos ángulos</p>

                <!-- Two separate file inputs -->
                <input type="file" id="cameraInput" accept="image/*" capture="environment" multiple style="display: none;">
                <input type="file" id="galleryInput" accept="image/*" multiple style="display: none;">

                <!-- Two buttons side by side -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin: 0.5rem 0;">
                    <button type="button" class="camera-btn" data-click-target="#cameraInput" style="font-size: 0.95rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 1.5rem; height: 1.5rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                        </svg>
                        Sacar Foto
                    </button>

                    <button type="button" class="camera-btn" data-click-target="#galleryInput" style="background: #10b981; font-size: 0.95rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 1.5rem; height: 1.5rem;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                        </svg>
                        Elegir de Galería
                    </button>
                </div>

                <div id="photoGrid" class="photo-grid"></div>
                <p id="photoCount" style="color: #6b7280; font-size: 0.85rem; margin: 0.5rem 0;">0/5 fotos (mínimo 2)</p>
                <div class="field-error" id="photosError">Agregá al menos 2 fotos de la mascota, desde distintos ángulos.</div>
            </div>

            <div class="card" id="locationCard">
                <h2 style="margin-top: 0; font-size: 1.25rem;"><x-quick-sighting.icon name="pin" /> ¿Dónde la viste? <span style="font-size: 0.85rem; color: #9ca3af; font-weight: normal;">(Solo Argentina)</span></h2>

                <div id="gpsStatus" class="gps-status" style="background: #e0f2fe; border-color: #0ea5e9; color: #075985;">
                    <x-quick-sighting.icon name="camera" /> Primero sacá una foto - detectaremos la ubicación automáticamente si tiene GPS. También podés usar la ubicación de tu dispositivo o ingresarla manualmente.
                </div>

                <button type="button" id="retryGps" class="camera-btn" style="display: block; background: #3b82f6;">
                    <x-quick-sighting.icon name="target" /> Usar ubicación del dispositivo
                </button>

                <button type="button" id="manualInputBtn" class="camera-btn" style="background: #6366f1; margin-top: 0.5rem;">
                    <x-quick-sighting.icon name="pencil" /> Ingresar ubicación manualmente
                </button>

                <!-- Map Container -->
                <div id="map"></div>
                <p class="map-hint" id="mapHint" style="display: none;"><x-quick-sighting.icon name="bulb" /> Mové el pin para marcar el lugar exacto</p>

                <!-- Map Zoom Controls -->
                <div class="map-controls" id="mapControls">
                    <button type="button" class="map-zoom-btn" id="zoomToCityBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM13.5 10.5h-6" />
                        </svg>
                        Ver ciudad
                    </button>
                    <button type="button" class="map-zoom-btn" id="zoomToStreetBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607ZM10.5 7.5v6m3-3h-6" />
                        </svg>
                        Ver calle
                    </button>
                </div>

                <!-- Zoom Level Indicator -->
                <div class="zoom-level-indicator" id="zoomLevelIndicator">
                    <span id="zoomLevelText">Nivel de zoom: Calle</span>
                </div>

                <!-- Recenter Button -->
                <button type="button" class="recenter-btn" id="recenterBtn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Centrar en el Pin
                </button>

                <div id="manualLocationContainer" style="display: none; margin-top: 1rem;">
                    <label>Describí el lugar en Argentina <span class="required">*</span></label>
                    <p style="color: #6b7280; font-size: 0.85rem; margin: 0.25rem 0;">
                        Contanos lo más detallado posible: calle, número, entre qué calles, barrio, ciudad y provincia de Argentina.
                    </p>
                    <textarea
                        name="manual_location"
                        id="manualLocationInput"
                        rows="3"
                        placeholder="Ej: Av. Corrientes 1234, entre Talcahuano y Uruguay, Barrio San Nicolás, CABA, Argentina"
                        minlength="15"
                        maxlength="500"
                    ></textarea>
                    <button type="button" id="geocodeBtn" class="camera-btn" style="background: #10b981; margin-top: 0.5rem;">
                        <x-quick-sighting.icon name="map" /> Ver en el mapa
                    </button>
                </div>
                <div class="field-error" id="locationError">Marcá dónde la viste: usá la ubicación del dispositivo o escribí la dirección (calle, ciudad y provincia).</div>
            </div>

            <div class="card">
                <h2 style="margin-top: 0; font-size: 1.25rem;"><x-quick-sighting.icon name="clock" /> ¿Cuándo la viste?</h2>
                <p style="color: #6b7280; font-size: 0.9rem;">Deslizá para ajustar el momento del avistamiento</p>

                <input type="hidden" name="seen_at" id="seenAtInput">

                <div class="time-slider-container">
                    <div class="time-display" id="timeDisplay">
                        <div class="time-absolute" id="timeAbsolute">Ahora</div>
                        <div class="time-relative" id="timeRelative">Justo en este momento</div>
                        <div class="time-freshness-indicator" id="timeFreshnessIndicator"><x-quick-sighting.icon name="dot" style="color: #16a34a" /> Muy reciente</div>
                    </div>

                    <input
                        type="range"
                        id="timeSlider"
                        class="time-slider"
                        min="0"
                        max="4320"
                        value="0"
                        step="5"
                    >

                    <div class="time-marks">
                        <span>Ahora</span>
                        <span>24hs</span>
                        <span>48hs</span>
                        <span>72hs</span>
                    </div>

                    <p class="time-hint"><x-quick-sighting.icon name="bulb" /> Cuanto más reciente el avistamiento, más chances de éxito</p>
                </div>
            </div>

            <div class="card" id="detailsCard">
                <h2 style="margin-top: 0; font-size: 1.25rem;"><x-quick-sighting.icon name="paw" /> ¿Qué viste?</h2>

                <label>¿Qué tipo de mascota es? <span class="required">*</span></label>
                <div class="visual-picker" id="speciesPicker">
                    <div class="picker-option">
                        <input type="radio" name="pet_species" id="species_dog" value="DOG" required>
                        <label for="species_dog" class="picker-label">
                            <div class="picker-icon"><x-quick-sighting.icon name="dog" /></div>
                            <div class="picker-text">Perro</div>
                        </label>
                    </div>
                    <div class="picker-option">
                        <input type="radio" name="pet_species" id="species_cat" value="CAT" required>
                        <label for="species_cat" class="picker-label">
                            <div class="picker-icon"><x-quick-sighting.icon name="cat" /></div>
                            <div class="picker-text">Gato</div>
                        </label>
                    </div>
                </div>

                <label>¿Sabés el sexo? <span class="required">*</span></label>
                <div class="field-error" id="speciesError">Elegí si es perro o gato.</div>

                <div class="visual-picker three-columns" id="genderPicker">
                    <div class="picker-option">
                        <input type="radio" name="pet_gender" id="gender_male" value="M" required>
                        <label for="gender_male" class="picker-label">
                            <div class="picker-icon"><x-quick-sighting.icon name="male" /></div>
                            <div class="picker-text">Macho</div>
                        </label>
                    </div>
                    <div class="picker-option">
                        <input type="radio" name="pet_gender" id="gender_female" value="F" required>
                        <label for="gender_female" class="picker-label">
                            <div class="picker-icon"><x-quick-sighting.icon name="female" /></div>
                            <div class="picker-text">Hembra</div>
                        </label>
                    </div>
                    <div class="picker-option">
                        <input type="radio" name="pet_gender" id="gender_unknown" value="U" required>
                        <label for="gender_unknown" class="picker-label">
                            <div class="picker-icon"><x-quick-sighting.icon name="help" /></div>
                            <div class="picker-text">No estoy<br>seguro/a</div>
                        </label>
                    </div>
                </div>

                <div class="field-error" id="genderError">Indicá el sexo, o elegí "No estoy seguro/a".</div>

                <label for="descriptionTextarea">Contanos qué viste <span class="required">*</span></label>
                <p class="story-intro">Respondé estas preguntas, una frase por cada una. Directo y concreto: así la familia la reconoce al toque.</p>
                <ol class="story-questions" id="storyQuestions">
                    <li><strong>¿Cómo es?</strong> Especie, tamaño, color, manchas.</li>
                    <li><strong>¿Tenía collar, chapita o ropa?</strong> Color y si tenía datos.</li>
                    <li><strong>¿Dónde estaba?</strong> Calle o esquina, ciudad y provincia.</li>
                    <li><strong>¿Qué hacía y hacia dónde iba?</strong> Asustada, herida, si se dejaba agarrar.</li>
                </ol>
                <div class="locality-nudge" id="localityNudge" aria-live="polite">
                    <span id="localityNudgeText"><x-quick-sighting.icon name="building" /> <strong>Muy importante:</strong> mencioná la <strong>ciudad o localidad y la provincia</strong> (ej: "en Ramos Mejía, Buenos Aires"). Así la familia que la busca la encuentra.</span>
                </div>
                <textarea name="description" id="descriptionTextarea" rows="4" placeholder="" required minlength="10" maxlength="1000" aria-describedby="descriptionError localityNudge"></textarea>
                <div style="display: flex; justify-content: flex-end; font-size: 0.8rem; color: #9ca3af;"><span id="descriptionCounter">0/10 caracteres mínimos</span></div>
                <div class="field-error" id="descriptionError">Falta la descripción: contanos al menos cómo es la mascota (mínimo 10 caracteres).</div>
            </div>

            <!-- Urgency Toggles -->
            <div class="card urgency-card" id="urgencyCard">
                <h2 style="margin-top: 0; font-size: 1.25rem;"><x-quick-sighting.icon name="alert" /> ¿Algo urgente?</h2>
                <p class="story-intro">Si alguna es cierta, activala: le damos prioridad y se lo contamos a su familia.</p>

                <div class="toggle-container">
                    <label class="toggle-label-text" for="petInjuredToggle">La mascota está herida</label>
                    <label class="toggle-switch">
                        <input type="checkbox" id="petInjuredToggle" name="pet_injured" value="1">
                        <span class="toggle-slider"></span>
                    </label>
                </div>

                <div class="toggle-container">
                    <label class="toggle-label-text" for="canHoldSoonToggle">Puedo retenerla en los próximos 10 minutos si aparece su familia</label>
                    <label class="toggle-switch">
                        <input type="checkbox" id="canHoldSoonToggle" name="can_hold_soon" value="1">
                        <span class="toggle-slider"></span>
                    </label>
                </div>

                <div class="holder-fields" id="holderFields" hidden>
                    <p class="holder-intro">Así su familia sabe a quién buscar y te puede llamar. Sólo la ven si coincide con una mascota perdida.</p>
                    <label for="holderNameInput">Tu nombre <span class="required">*</span></label>
                    <input type="text" id="holderNameInput" name="holder_name" maxlength="80" autocomplete="name" value="{{ auth()->user()?->name }}">
                    <div class="field-error" id="holderNameError">Dejanos tu nombre.</div>
                    <label for="holderPhoneInput">Tu teléfono, con código de área <span class="required">*</span></label>
                    <input type="tel" id="holderPhoneInput" name="holder_phone" maxlength="32" inputmode="tel" autocomplete="tel" placeholder="11 5555 1234" value="{{ auth()->user()?->phone }}">
                    <div class="field-error" id="holderPhoneError">Dejanos un teléfono válido, con código de área.</div>
                </div>
            </div>

            <div class="card retention-card">
                <h2 style="margin-top: 0; font-size: 1.25rem;"><x-quick-sighting.icon name="home" /> ¿Lo tenés en tu casa?</h2>
                <p style="color: #78350f; font-size: 0.9rem; margin: 0;">
                    Si tenés a este animal retenido en tu casa (en tránsito), cuando termines este aviso publicalo también como encontrado en Misión Mascota: así su familia lo reconoce y puede contactarte.
                </p>
            </div>

            <!-- Contact Info Section -->
            @guest
            <div class="card">
                <h2 style="margin-top: 0; font-size: 1.25rem;"><x-quick-sighting.icon name="phone" /> Contacto (opcional)</h2>
                <p style="color: #6b7280; font-size: 0.9rem;">Dejanos tu contacto por si necesitamos más información sobre este avistamiento</p>

                <label>Tu contacto <span style="color: #6b7280; font-size: 0.85rem;">(opcional)</span></label>
                <p style="color: #6b7280; font-size: 0.85rem; margin: 0.25rem 0;">
                    Podés dejar tu teléfono, email, red social, o lo que prefieras. No es obligatorio.
                </p>
                <textarea
                    name="contact_info"
                    rows="2"
                    placeholder="Ej: 11-5555-1234 o @miusuario en Instagram o mimail@ejemplo.com"
                    maxlength="200"
                ></textarea>
            </div>
            @else
            <div class="card">
                <div style="text-align: center; padding: 1.5rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem; color: #16a34a;"><x-quick-sighting.icon name="check" /></div>
                    <h3 style="font-size: 1.5rem; font-weight: 700; color: #059669; margin-bottom: 0.5rem;">
                        ¡Gracias por estar registrado!
                    </h3>
                    <p style="color: #6b7280; font-size: 0.95rem;">
                        Tu reporte suma confianza a la red solidaria.
                    </p>
                    <div style="margin-top: 1rem; padding: 0.75rem; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border-radius: 0.5rem;">
                        <p style="color: #166534; font-size: 0.875rem; margin: 0;">
                            <x-quick-sighting.icon name="user" /> Reportando como <strong>{{ auth()->user()->name ?? auth()->user()->username }}</strong>
                        </p>
                    </div>
                </div>
            </div>
            @endguest

            @if($liveFollowup)
                <div class="mb-3 rounded-xl border border-gray-200 border-l-4 border-l-orange-500 bg-white p-4 text-left text-sm leading-relaxed text-gray-700">
                    <p class="font-semibold text-gray-900">Después de enviar, quedate un minuto</p>
                    <p class="mt-1">Vamos a comparar tu foto con las mascotas perdidas de la zona y te mostramos en vivo las que se parecen. Si alguna es, podés ayudar a que vuelva a su casa.</p>
                </div>
            @endif
            <button type="submit" class="submit-btn is-incomplete" id="submitBtn" data-label="{{ $liveFollowup ? 'Enviar y buscar a su familia' : 'Enviar reporte' }}">
                {{ $liveFollowup ? 'Enviar y buscar a su familia' : 'Enviar reporte' }}
            </button>
            <div class="missing-summary" id="missingSummary" role="status" aria-live="polite">
                <strong id="missingSummaryTitle">Para enviar el reporte te falta:</strong>
                <ul id="missingSummaryList"></ul>
            </div>
        </form>

        <!-- Upload Progress Overlay -->
        <div class="upload-overlay" id="uploadOverlay">
            <div class="upload-progress-card">
                <div class="upload-icon"><x-quick-sighting.icon name="upload" /></div>
                <div class="upload-title">Enviando reporte...</div>
                <div class="upload-subtitle">Por favor esperá, estamos subiendo las fotos</div>
                <div class="upload-progress-bar-bg">
                    <div class="upload-progress-bar-fill" id="uploadProgressBarFill"></div>
                </div>
                <div class="upload-percentage" id="uploadPercentage">0%</div>
                <div class="upload-status" id="uploadStatus">Preparando...</div>

                <!-- Completion Time Display -->
                <div class="upload-completion-time" id="uploadCompletionTime">
                    <div class="upload-completion-time-text"><x-quick-sighting.icon name="zap" /> Completaste el reporte en</div>
                    <div class="upload-completion-time-value" id="uploadCompletionTimeValue">--</div>
                </div>

                <!-- Rotating Tips -->
                <div class="upload-tips">
                    <div class="upload-tips-container" id="uploadTipsContainer">
                        <div class="upload-tip-content active" data-tip="0">
                            <div class="upload-tip-icon"><x-quick-sighting.icon name="home" /></div>
                            <div class="upload-tip-text">
                                <strong>Misión Mascota</strong> es una comunidad en crecimiento de personas que ayudan a reunir mascotas perdidas con sus familias. ¡Gracias por ser parte!
                            </div>
                        </div>
                        <div class="upload-tip-content" data-tip="1">
                            <div class="upload-tip-icon"><x-quick-sighting.icon name="bot" /></div>
                            <div class="upload-tip-text">
                                <strong>¡Usamos tecnología real!</strong> Tu avistamiento se coteja con la base de datos de mascotas buscadas para poder trazar su rumbo. La tecnología al servicio del amor.
                            </div>
                        </div>
                        <div class="upload-tip-content" data-tip="2">
                            <div class="upload-tip-icon"><x-quick-sighting.icon name="pin" /></div>
                            <div class="upload-tip-text">
                                <strong>Cada kilómetro cuenta.</strong> Cuando una mascota se pierde, puede alejarse varios kilómetros de su hogar. Tu avistamiento puede ser la pista que faltaba.
                            </div>
                        </div>
                        <div class="upload-tip-content" data-tip="3">
                            <div class="upload-tip-icon"><x-quick-sighting.icon name="gift" /></div>
                            <div class="upload-tip-text">
                                <strong>Apoyo de la comunidad.</strong> Lo que hacemos es fruto de los aportes de la comunidad mascotera argentina.
                            </div>
                        </div>
                        <div class="upload-tip-content" data-tip="4">
                            <div class="upload-tip-icon"><x-quick-sighting.icon name="clock" /></div>
                            <div class="upload-tip-text">
                                <strong>Las primeras 48 horas son cruciales.</strong> Por eso hacemos que reportar sea súper rápido. Cuanto antes llegue tu avistamiento, más chances hay de reunir a la familia.
                            </div>
                        </div>
                        <div class="upload-tip-content" data-tip="5">
                            <div class="upload-tip-icon"><x-quick-sighting.icon name="heart" /></div>
                            <div class="upload-tip-text">
                                <strong>Sos un héroe anónimo.</strong> Aunque no lo veas, del otro lado hay una familia agradecida de que haya personas como vos. Tu reporte podría cambiarles el día... ¡o la vida entera!
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Google Maps loaded in head -->

    <script @cspNonce>
        let submitAttempted = false;
        let localityNudgeAcknowledged = false;

        const PROVINCE_PATTERN = new RegExp('\\b(' + [
            'buenos aires', 'bs\\.? ?as', 'pba', 'gba', 'conurbano', 'caba', 'capital federal', 'ciudad autonoma',
            'catamarca', 'chaco', 'chubut', 'cordoba', 'corrientes', 'entre rios', 'formosa', 'jujuy',
            'la pampa', 'la rioja', 'mendoza', 'misiones', 'neuquen', 'rio negro', 'salta', 'san juan',
            'san luis', 'santa cruz', 'santa fe', 'santiago del estero', 'tierra del fuego', 'tucuman', 'provincia',
        ].join('|') + ')\\b');

        // Form completion time tracking
        const formStartTime = Date.now();

        function getCompletionTime() {
            const elapsedMs = Date.now() - formStartTime;
            const elapsedSeconds = Math.floor(elapsedMs / 1000);
            return elapsedSeconds;
        }

        function formatCompletionTime(seconds) {
            if (seconds < 60) {
                return `${seconds} segundo${seconds === 1 ? '' : 's'}`;
            } else if (seconds < 3600) {
                const mins = Math.floor(seconds / 60);
                const secs = seconds % 60;
                if (secs === 0) {
                    return `${mins} minuto${mins === 1 ? '' : 's'}`;
                } else {
                    return `${mins} minuto${mins === 1 ? '' : 's'} y ${secs} segundo${secs === 1 ? '' : 's'}`;
                }
            } else {
                const hours = Math.floor(seconds / 3600);
                const mins = Math.floor((seconds % 3600) / 60);
                if (mins === 0) {
                    return `${hours} hora${hours === 1 ? '' : 's'}`;
                } else {
                    return `${hours} hora${hours === 1 ? '' : 's'} y ${mins} minuto${mins === 1 ? '' : 's'}`;
                }
            }
        }

        function qsIcon(name, style = '') {
            const paths = @js(\App\View\Components\QuickSighting\Icon::PATHS);

            return '<svg class="qs-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"'
                + (style ? ' style="' + style + '"' : '') + '>' + (paths[name] || '') + '</svg>';
        }

        document.querySelectorAll('.urgency-card').forEach((card) => {
            const toggles = card.querySelectorAll('input[type="checkbox"]');
            const refresh = () => card.classList.toggle('is-urgent', Array.from(toggles).some((toggle) => toggle.checked));

            toggles.forEach((toggle) => toggle.addEventListener('change', refresh));
            refresh();
        });

        (function () {
            const holdToggle = document.getElementById('canHoldSoonToggle');
            const holderFields = document.getElementById('holderFields');
            const showHolderFields = () => {
                holderFields.hidden = !holdToggle.checked;
                if (holdToggle.checked && document.getElementById('holderNameInput').value.trim() === '') {
                    setTimeout(() => document.getElementById('holderNameInput').focus({ preventScroll: true }), 50);
                }
            };

            holdToggle.addEventListener('change', () => {
                showHolderFields();
                checkFormValidity();
            });
            ['holderNameInput', 'holderPhoneInput'].forEach((id) => {
                document.getElementById(id).addEventListener('input', () => checkFormValidity());
            });
            showHolderFields();
        })();

        function getCompletionMessage(seconds) {
            if (seconds < 60) {
                return qsIcon('zap') + ' ¡Velocidad récord!';
            } else if (seconds < 120) {
                return qsIcon('zap') + ' ¡Súper rápido!';
            } else if (seconds < 300) {
                return qsIcon('zap') + ' ¡Excelente tiempo!';
            } else if (seconds < 600) {
                return qsIcon('check') + ' Completaste el reporte en';
            } else {
                return qsIcon('check') + ' Completaste el reporte en';
            }
        }

        // Tips Rotation
        let currentTip = 0;
        const tips = document.querySelectorAll('.tip-content');
        const totalTips = tips.length;

        function rotateTips() {
            // Fade out current tip
            tips[currentTip].classList.remove('active');

            // Move to next tip
            currentTip = (currentTip + 1) % totalTips;

            // Fade in next tip
            tips[currentTip].classList.add('active');
        }

        // Rotate tips every 5 seconds
        setInterval(rotateTips, 5000);

        // Service Worker Registration
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/avistaje-sw.js', { scope: '/avistaje', updateViaCache: 'none' }).then(function(registration) {
                registration.update().catch(function() {});
            }).catch(function(error) {
                console.log('Service Worker registration failed:', error);
            });
        }

        // Browser detection
        function detectBrowser() {
            const userAgent = navigator.userAgent.toLowerCase();
            const isFirefox = userAgent.indexOf('firefox') > -1;
            const isSafari = userAgent.indexOf('safari') > -1 && userAgent.indexOf('chrome') === -1;
            const isIOS = /iphone|ipad|ipod/.test(userAgent);
            const isChrome = userAgent.indexOf('chrome') > -1 || userAgent.indexOf('edg') > -1;

            return { isFirefox, isSafari, isIOS, isChrome };
        }

        // PWA Install Prompt
        let deferredPrompt;
        const browser = detectBrowser();

        // Check for beforeinstallprompt support (Chrome/Edge)
        let promptShown = false;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            document.getElementById('installPrompt').style.display = 'block';
            promptShown = true;
        });

        document.getElementById('installBtn').addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                console.log(`User response: ${outcome}`);
                deferredPrompt = null;
                document.getElementById('installPrompt').style.display = 'none';
            }
        });

        // Show browser-specific instructions after a delay if no prompt shown
        setTimeout(() => {
            if (!promptShown) {
                const instructionsDiv = document.getElementById('browserInstallInstructions');
                const instructionText = document.getElementById('browserInstructionText');

                if (browser.isFirefox) {
                    instructionText.innerHTML = 'En <strong>Firefox</strong>, podés instalarla desde el menú: <strong>⋮ → Instalar</strong>';
                    instructionsDiv.style.display = 'block';
                } else if (browser.isIOS) {
                    instructionText.innerHTML = 'En <strong>iOS Safari</strong>, tocá el botón <strong>Compartir</strong> y luego <strong>"Agregar a inicio"</strong>';
                    instructionsDiv.style.display = 'block';
                } else if (browser.isSafari) {
                    instructionText.innerHTML = 'En <strong>Safari</strong>, podés agregarla a Dock desde: <strong>Archivo → Agregar a Dock</strong>';
                    instructionsDiv.style.display = 'block';
                }
            }
        }, 2000); // Wait 2 seconds to check if Chrome prompt appears

        // Photo handling
        const cameraInput = document.getElementById('cameraInput');
        const galleryInput = document.getElementById('galleryInput');
        const photoGrid = document.getElementById('photoGrid');
        const photoCount = document.getElementById('photoCount');
        let selectedFiles = [];
        let photosExifData = []; // Store EXIF data for each photo

        // Extract EXIF data from image
        function extractExifData(file) {
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = new Image();
                    img.onload = function() {
                        try {
                            EXIF.getData(img, function() {
                                const allTags = EXIF.getAllTags(this);

                                // Extract key EXIF data
                                const exifData = {
                                    fileName: file.name,
                                    fileSize: file.size,
                                    fileType: file.type,
                                    dateTime: EXIF.getTag(this, 'DateTime') || null,
                                    dateTimeOriginal: EXIF.getTag(this, 'DateTimeOriginal') || null,
                                    dateTimeDigitized: EXIF.getTag(this, 'DateTimeDigitized') || null,
                                    make: EXIF.getTag(this, 'Make') || null,
                                    model: EXIF.getTag(this, 'Model') || null,
                                    orientation: EXIF.getTag(this, 'Orientation') || null,
                                    xResolution: EXIF.getTag(this, 'XResolution') || null,
                                    yResolution: EXIF.getTag(this, 'YResolution') || null,
                                    software: EXIF.getTag(this, 'Software') || null,
                                    gps: {
                                        latitude: EXIF.getTag(this, 'GPSLatitude') || null,
                                        latitudeRef: EXIF.getTag(this, 'GPSLatitudeRef') || null,
                                        longitude: EXIF.getTag(this, 'GPSLongitude') || null,
                                        longitudeRef: EXIF.getTag(this, 'GPSLongitudeRef') || null,
                                        altitude: EXIF.getTag(this, 'GPSAltitude') || null,
                                        altitudeRef: EXIF.getTag(this, 'GPSAltitudeRef') || null,
                                        timestamp: EXIF.getTag(this, 'GPSTimeStamp') || null,
                                        datestamp: EXIF.getTag(this, 'GPSDateStamp') || null,
                                    }
                                };

                                // Convert GPS to decimal if available
                                if (exifData.gps.latitude && exifData.gps.longitude) {
                                    exifData.gps.latitudeDecimal = convertDMSToDD(
                                        exifData.gps.latitude,
                                        exifData.gps.latitudeRef
                                    );
                                    exifData.gps.longitudeDecimal = convertDMSToDD(
                                        exifData.gps.longitude,
                                        exifData.gps.longitudeRef
                                    );
                                }

                                resolve(exifData);
                            });
                        } catch (error) {
                            console.warn('Error extracting EXIF:', error);
                            resolve({
                                fileName: file.name,
                                fileSize: file.size,
                                fileType: file.type,
                                error: 'Failed to extract EXIF data'
                            });
                        }
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            });
        }

        // Convert GPS DMS (Degrees, Minutes, Seconds) to Decimal Degrees
        function convertDMSToDD(dms, ref) {
            if (!dms || dms.length < 3) return null;

            const degrees = dms[0];
            const minutes = dms[1];
            const seconds = dms[2];

            let dd = degrees + minutes/60 + seconds/3600;

            if (ref === 'S' || ref === 'W') {
                dd = dd * -1;
            }

            return dd;
        }

        // Compress image before adding to array
        function compressImage(file, maxWidth = 1920, quality = 0.8) {
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = new Image();
                    img.onload = function() {
                        const canvas = document.createElement('canvas');
                        let width = img.width;
                        let height = img.height;

                        // Calculate new dimensions maintaining aspect ratio
                        if (width > maxWidth) {
                            height = (height * maxWidth) / width;
                            width = maxWidth;
                        }

                        canvas.width = width;
                        canvas.height = height;

                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        // Convert to blob (compressed)
                        canvas.toBlob((blob) => {
                            // Create a new File object with compressed data
                            const compressedFile = new File([blob], file.name, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            resolve(compressedFile);
                        }, 'image/jpeg', quality);
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            });
        }

        // Shared handler for both camera and gallery inputs
        async function handleFileSelection(e) {
            const files = Array.from(e.target.files);

            // Limit to 5 photos total
            const remainingSlots = 5 - selectedFiles.length;
            const filesToAdd = files.slice(0, remainingSlots);

            for (const file of filesToAdd) {
                // STEP 1: Extract EXIF data BEFORE compression
                const exifData = await extractExifData(file);
                photosExifData.push(exifData);

                // Update hidden field with EXIF data as JSON
                document.getElementById('photosExifData').value = JSON.stringify(photosExifData);

                console.log('EXIF data extracted:', exifData);

                // STEP 1.5: Update time slider from EXIF timestamp
                updateTimeSliderFromExif(exifData);

                // STEP 1.6: Check for GPS in EXIF and use it (PRIORITY 1)
                if (!hasGPS && exifData.gps && exifData.gps.latitudeDecimal && exifData.gps.longitudeDecimal) {
                    const lat = exifData.gps.latitudeDecimal;
                    const lng = exifData.gps.longitudeDecimal;

                    // Check if coordinates are in Argentina (rough bounds)
                    // Argentina: lat -55 to -21, lng -73 to -53
                    if (lat >= -56 && lat <= -20 && lng >= -74 && lng <= -52) {
                        console.log('GPS found in photo EXIF:', lat, lng);

                        document.getElementById('gps_latitude').value = lat;
                        document.getElementById('gps_longitude').value = lng;
                        hasGPS = true;

                        gpsStatus.className = 'gps-status gps-success';
                        gpsStatus.innerHTML = `${qsIcon('check')} ¡Ubicación detectada desde la foto! (Argentina)`;
                        retryGpsBtn.style.display = 'none';

                        // Hide manual location input since we have GPS
                        const manualLocationContainer = document.getElementById('manualLocationContainer');
                        const manualLocationInput = document.getElementById('manualLocationInput');
                        manualLocationContainer.style.display = 'none';
                        manualLocationInput.required = false;

                        // Initialize map with GPS coordinates from photo
                        initMap(lat, lng, null);

                        checkFormValidity();
                    } else {
                        console.warn('GPS coordinates found but outside Argentina bounds:', lat, lng);
                    }
                }

                // STEP 2: Compress image after EXIF extraction
                const compressedFile = await compressImage(file);
                selectedFiles.push(compressedFile);

                const reader = new FileReader();
                reader.onload = function(e) {
                    const photoItem = document.createElement('div');
                    photoItem.className = 'photo-item';
                    photoItem.innerHTML = `
                        <img src="${e.target.result}" class="photo-preview" alt="Preview">
                        <button type="button" class="remove-photo" data-photo-index="${selectedFiles.length - 1}">&times;</button>
                    `;
                    photoGrid.appendChild(photoItem);
                    updatePhotoCount();
                    checkFormValidity();
                };

                reader.readAsDataURL(compressedFile);
            }

            // Reset input so same file can be selected again
            e.target.value = '';
        }

        // Add event listeners to both inputs
        cameraInput.addEventListener('change', handleFileSelection);
        galleryInput.addEventListener('change', handleFileSelection);
        photoGrid.addEventListener('click', function(e) {
            const removeButton = e.target.closest('.remove-photo');
            if (removeButton) {
                removePhoto(Number(removeButton.dataset.photoIndex));
            }
        });

        window.removePhoto = function(index) {
            // Remove from both arrays
            selectedFiles.splice(index, 1);
            photosExifData.splice(index, 1);

            // Update hidden field
            document.getElementById('photosExifData').value = JSON.stringify(photosExifData);

            // Rebuild photo grid
            photoGrid.innerHTML = '';

            selectedFiles.forEach((file, i) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const photoItem = document.createElement('div');
                    photoItem.className = 'photo-item';
                    photoItem.innerHTML = `
                        <img src="${e.target.result}" class="photo-preview" alt="Preview">
                        <button type="button" class="remove-photo" data-photo-index="${i}">&times;</button>
                    `;
                    photoGrid.appendChild(photoItem);
                };
                reader.readAsDataURL(file);
            });

            updatePhotoCount();
            checkFormValidity();
        };

        function updatePhotoCount() {
            photoCount.textContent = selectedFiles.length < 2
                ? `${selectedFiles.length}/5 fotos (mínimo 2)`
                : `${selectedFiles.length}/5 fotos`;
            updateProgress();
        }

        // Geolocation and Map
        let hasGPS = false;
        let map = null;
        let marker = null;
        let accuracyCircle = null;
        let currentZoomLevel = 16; // Default street level
        const gpsStatus = document.getElementById('gpsStatus');
        const retryGpsBtn = document.getElementById('retryGps');
        const mapElement = document.getElementById('map');
        const mapHint = document.getElementById('mapHint');
        const mapControls = document.getElementById('mapControls');
        const zoomLevelIndicator = document.getElementById('zoomLevelIndicator');
        const zoomLevelText = document.getElementById('zoomLevelText');
        const recenterBtn = document.getElementById('recenterBtn');

        // Update zoom level indicator
        function updateZoomIndicator() {
            if (!map) return;

            const zoom = map.getZoom();
            currentZoomLevel = zoom;

            let levelText = '';
            let levelEmoji = '';

            if (zoom >= 16) {
                levelText = 'Nivel de zoom: Calle (Preciso)';
                levelEmoji = qsIcon('target');
            } else if (zoom >= 13) {
                levelText = 'Nivel de zoom: Barrio';
                levelEmoji = qsIcon('home');
            } else if (zoom >= 11) {
                levelText = 'Nivel de zoom: Ciudad';
                levelEmoji = qsIcon('building');
            } else {
                levelText = 'Nivel de zoom: Región';
                levelEmoji = qsIcon('map');
            }

            zoomLevelText.innerHTML = `${levelEmoji} ${levelText}`;
        }

        // Initialize map with draggable marker
        function initMap(lat, lng, accuracy = null) {
            if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
                console.warn('Google Maps not loaded yet, retrying...');
                setTimeout(() => initMap(lat, lng, accuracy), 500);
                return;
            }

            const position = { lat: lat, lng: lng };

            // Create map
            map = new google.maps.Map(mapElement, {
                zoom: 16,
                center: position,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
                styles: [
                    { featureType: "poi", stylers: [{ visibility: "off" }] },
                    { featureType: "transit", stylers: [{ visibility: "off" }] }
                ]
            });
            currentZoomLevel = 16;

            // Add accuracy circle if available
            if (accuracy && accuracy < 1000) {
                accuracyCircle = new google.maps.Circle({
                    map: map,
                    center: position,
                    radius: accuracy,
                    strokeColor: '#3b82f6',
                    strokeOpacity: 0.5,
                    strokeWeight: 2,
                    fillColor: '#3b82f6',
                    fillOpacity: 0.1
                });
            }

            // Create draggable marker
            marker = new google.maps.Marker({
                position: position,
                map: map,
                draggable: true,
                title: 'Arrastrá para ajustar la ubicación',
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 12,
                    fillColor: '#ef4444',
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 3
                }
            });

            // Track drag state for smoother experience
            let isDragging = false;

            marker.addListener('dragstart', function() {
                isDragging = true;
                gpsStatus.innerHTML = `${qsIcon('loader')} Moviendo pin...`;
            });

            marker.addListener('drag', function() {
                // Update accuracy circle position if it exists
                if (accuracyCircle) {
                    accuracyCircle.setCenter(marker.getPosition());
                }
            });

            // Update coordinates when marker is dragged
            marker.addListener('dragend', function() {
                isDragging = false;
                const pos = marker.getPosition();

                document.getElementById('gps_latitude').value = pos.lat();
                document.getElementById('gps_longitude').value = pos.lng();

                gpsStatus.innerHTML = `${qsIcon('check')} Ubicación ajustada`;
            });

            // Update zoom indicator when zoom changes
            map.addListener('zoom_changed', updateZoomIndicator);

            // Show recenter button when map is moved
            map.addListener('idle', function() {
                if (!isDragging) {
                    const center = map.getCenter();
                    const markerPos = marker.getPosition();

                    // Calculate distance between center and marker
                    const distance = google.maps.geometry
                        ? google.maps.geometry.spherical.computeDistanceBetween(center, markerPos)
                        : Math.sqrt(Math.pow((center.lat() - markerPos.lat()) * 111320, 2) + Math.pow((center.lng() - markerPos.lng()) * 111320 * Math.cos(center.lat() * Math.PI / 180), 2));

                    // Show recenter button if marker is more than 100m from center
                    if (distance > 100) {
                        recenterBtn.classList.add('visible');
                    } else {
                        recenterBtn.classList.remove('visible');
                    }
                }
            });

            // Allow clicking on map to move marker
            map.addListener('click', function(e) {
                marker.setPosition(e.latLng);
                if (accuracyCircle) {
                    accuracyCircle.setCenter(e.latLng);
                }
                document.getElementById('gps_latitude').value = e.latLng.lat();
                document.getElementById('gps_longitude').value = e.latLng.lng();
                gpsStatus.innerHTML = `${qsIcon('check')} Ubicación actualizada`;
            });

            // Show map, hint, and controls
            mapElement.classList.add('map-visible');
            mapHint.innerHTML = qsIcon('bulb') + ' Arrastrá el pin rojo o hacé clic en el mapa para marcar el lugar exacto';
            mapHint.style.display = 'block';
            mapControls.classList.add('visible');
            zoomLevelIndicator.classList.add('visible');

            // Initialize zoom indicator
            updateZoomIndicator();
        }

        function getLocation() {
            if ('geolocation' in navigator) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;

                        // Check if coordinates are in Argentina (rough bounds)
                        // Argentina: lat -55 to -21, lng -73 to -53
                        if (lat >= -56 && lat <= -20 && lng >= -74 && lng <= -52) {
                            document.getElementById('gps_latitude').value = lat;
                            document.getElementById('gps_longitude').value = lng;
                            document.getElementById('gps_accuracy').value = position.coords.accuracy;

                            gpsStatus.className = 'gps-status gps-success';
                            gpsStatus.innerHTML = `${qsIcon('check')} ¡Listo! Ubicación detectada (${Math.round(position.coords.accuracy)}m de precisión) - Argentina`;
                            retryGpsBtn.style.display = 'none';
                            hasGPS = true;

                            // Hide manual location input since we have GPS
                            const manualLocationContainer = document.getElementById('manualLocationContainer');
                            const manualLocationInput = document.getElementById('manualLocationInput');
                            manualLocationContainer.style.display = 'none';
                            manualLocationInput.required = false;

                            // Initialize map with GPS coordinates and accuracy
                            initMap(lat, lng, position.coords.accuracy);

                            checkFormValidity();
                        } else {
                            // Location is outside Argentina
                            gpsStatus.className = 'gps-status gps-error';
                            gpsStatus.innerHTML = `${qsIcon('x')} Tu ubicación está fuera de Argentina. Este servicio es solo para Argentina. Por favor, escribí una ubicación en Argentina.`;
                            retryGpsBtn.style.display = 'none';
                            hasGPS = false;

                            // Show manual location input
                            const manualLocationContainer = document.getElementById('manualLocationContainer');
                            const manualLocationInput = document.getElementById('manualLocationInput');
                            manualLocationContainer.style.display = 'block';
                            manualLocationInput.required = true;

                            checkFormValidity();
                        }
                    },
                    function(error) {
                        gpsStatus.className = 'gps-status gps-error';
                        gpsStatus.innerHTML = `${qsIcon('x')} No pudimos obtener tu ubicación. Por favor, escribí dónde la viste (en Argentina).`;
                        retryGpsBtn.style.display = 'block';
                        hasGPS = false;

                        // Show manual location input
                        const manualLocationContainer = document.getElementById('manualLocationContainer');
                        const manualLocationInput = document.getElementById('manualLocationInput');
                        manualLocationContainer.style.display = 'block';
                        manualLocationInput.required = true;

                        checkFormValidity();
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            } else {
                gpsStatus.className = 'gps-status gps-error';
                gpsStatus.innerHTML = qsIcon('x') + ' Tu dispositivo no puede compartir ubicación. Por favor, escribí dónde la viste (en Argentina).';
                hasGPS = false;

                // Show manual location input
                const manualLocationContainer = document.getElementById('manualLocationContainer');
                const manualLocationInput = document.getElementById('manualLocationInput');
                manualLocationContainer.style.display = 'block';
                manualLocationInput.required = true;
            }
        }

        retryGpsBtn.addEventListener('click', function() {
            gpsStatus.className = 'gps-status gps-loading';
            gpsStatus.innerHTML = 'Buscando tu ubicación del dispositivo...';
            getLocation();
        });

        // Manual input button - always visible for user preference
        const manualInputBtn = document.getElementById('manualInputBtn');
        manualInputBtn.addEventListener('click', function() {
            const manualLocationContainer = document.getElementById('manualLocationContainer');
            const manualLocationInput = document.getElementById('manualLocationInput');

            // Show manual location input
            manualLocationContainer.style.display = 'block';
            manualLocationInput.required = true;
            manualLocationInput.focus();

            // Update status
            gpsStatus.className = 'gps-status' ;
            gpsStatus.style.background = '#fef3c7';
            gpsStatus.style.borderColor = '#f59e0b';
            gpsStatus.style.color = '#92400e';
            gpsStatus.innerHTML = qsIcon('pencil') + ' Ingresá la ubicación manualmente y luego hacé clic en "Ver en el Mapa"';
        });

        // Don't call getLocation() immediately - wait for photo upload first
        // If user doesn't upload photos with GPS, they can click retry button to use device GPS

        // Recenter button - bring marker back to view
        recenterBtn.addEventListener('click', function() {
            if (!map || !marker) return;

            map.panTo(marker.getPosition());

            // Hide recenter button
            recenterBtn.classList.remove('visible');
        });

        // Zoom control buttons
        document.getElementById('zoomToCityBtn').addEventListener('click', function() {
            if (!map) return;

            map.setCenter(marker.getPosition());
            map.setZoom(11);
        });

        document.getElementById('zoomToStreetBtn').addEventListener('click', function() {
            if (!map) return;

            map.setCenter(marker.getPosition());
            map.setZoom(16);
        });

        // Manual location input listener
        const manualLocationInput = document.getElementById('manualLocationInput');
        manualLocationInput.addEventListener('input', checkFormValidity);

        // Geocode manual location using Google Maps Geocoder
        const geocodeBtn = document.getElementById('geocodeBtn');
        geocodeBtn.addEventListener('click', async function() {
            const address = manualLocationInput.value.trim();

            if (address.length < 15) {
                alert('Por favor, escribí un poco más de detalle sobre la ubicación (mínimo 15 caracteres).');
                return;
            }

            geocodeBtn.innerHTML = qsIcon('loader') + ' Buscando en el mapa...';
            geocodeBtn.disabled = true;

            try {
                const geocoder = new google.maps.Geocoder();
                geocoder.geocode({
                    address: address,
                    componentRestrictions: { country: 'AR' }
                }, function(results, status) {
                    geocodeBtn.innerHTML = qsIcon('map') + ' Ver en el mapa';
                    geocodeBtn.disabled = false;

                    if (status === 'OK' && results.length > 0) {
                        const lat = results[0].geometry.location.lat();
                        const lng = results[0].geometry.location.lng();

                        // Update GPS fields
                        document.getElementById('gps_latitude').value = lat;
                        document.getElementById('gps_longitude').value = lng;
                        hasGPS = true;

                        // Initialize or update map
                        if (!map) {
                            initMap(lat, lng, null);
                        } else {
                            const pos = new google.maps.LatLng(lat, lng);
                            marker.setPosition(pos);
                            if (accuracyCircle) {
                                accuracyCircle.setCenter(pos);
                            }
                            map.setCenter(pos);
                            map.setZoom(16);
                            currentZoomLevel = 16;
                            updateZoomIndicator();
                        }

                        gpsStatus.className = 'gps-status gps-success';
                        gpsStatus.innerHTML = `${qsIcon('check')} ¡Perfecto! Ya ubicamos el lugar en el mapa`;
                        checkFormValidity();
                    } else {
                        alert('No pudimos encontrar esa dirección. Fijate si está bien escrita o probá con más detalles.');
                    }
                });
            } catch (error) {
                console.error('Geocoding error:', error);
                geocodeBtn.innerHTML = qsIcon('map') + ' Ver en el mapa';
                geocodeBtn.disabled = false;
                alert('Hubo un error al buscar la dirección. Por favor, intentá nuevamente.');
            }
        });

        // Function to update time slider from EXIF data
        function updateTimeSliderFromExif(exifData) {
            // Try to get the photo timestamp from EXIF
            const exifDateTime = exifData.dateTimeOriginal || exifData.dateTime || exifData.dateTimeDigitized;

            if (!exifDateTime) {
                console.log('No EXIF datetime found in photo');
                return;
            }

            try {
                // Parse EXIF datetime format: "YYYY:MM:DD HH:MM:SS"
                const exifParts = exifDateTime.split(' ');
                if (exifParts.length !== 2) {
                    console.warn('Invalid EXIF datetime format:', exifDateTime);
                    return;
                }

                const datePart = exifParts[0].replace(/:/g, '-'); // Convert "YYYY:MM:DD" to "YYYY-MM-DD"
                const timePart = exifParts[1]; // "HH:MM:SS"
                const photoTimestamp = new Date(`${datePart}T${timePart}`);

                if (isNaN(photoTimestamp.getTime())) {
                    console.warn('Could not parse EXIF datetime:', exifDateTime);
                    return;
                }

                // Calculate minutes difference from now
                const nowTime = new Date();
                const diffMs = nowTime - photoTimestamp;
                const diffMinutes = Math.round(diffMs / 60000); // Convert milliseconds to minutes

                // Only update if the photo was taken in the past and within our slider range (0-72 hours)
                if (diffMinutes >= 0 && diffMinutes <= 4320) {
                    console.log(`Photo taken ${diffMinutes} minutes ago, updating slider`);
                    timeSlider.value = diffMinutes;
                    updateTimeDisplay();

                    // Show brief notification that time was auto-detected
                    const timeDisplay = document.getElementById('timeDisplay');
                    const originalBorder = timeDisplay.style.borderColor;
                    timeDisplay.style.borderColor = '#10b981';
                    timeDisplay.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.2)';

                    // Add a checkmark notification
                    const notification = document.createElement('div');
                    notification.innerHTML = qsIcon('check') + ' Hora detectada automáticamente desde la foto';
                    notification.style.cssText = 'background: #10b981; color: white; padding: 0.75rem; border-radius: 0.5rem; text-align: center; font-size: 0.875rem; font-weight: 600; margin-top: 0.5rem; animation: fadeIn 0.3s ease;';
                    timeDisplay.parentElement.insertBefore(notification, timeDisplay.nextSibling);

                    // Remove notification after 4 seconds
                    setTimeout(() => {
                        notification.style.opacity = '0';
                        notification.style.transition = 'opacity 0.5s';
                        setTimeout(() => notification.remove(), 500);
                        timeDisplay.style.borderColor = originalBorder;
                        timeDisplay.style.boxShadow = '';
                    }, 4000);
                } else if (diffMinutes < 0) {
                    console.log('Photo timestamp is in the future, using current time');
                } else {
                    console.log(`Photo is too old (${diffMinutes} minutes), keeping slider at max`);
                    timeSlider.value = 4320; // Set to 72 hours
                    updateTimeDisplay();
                }
            } catch (error) {
                console.error('Error parsing EXIF datetime:', error);
            }
        }

        // Time Slider functionality
        const timeSlider = document.getElementById('timeSlider');
        const timeAbsolute = document.getElementById('timeAbsolute');
        const timeRelative = document.getElementById('timeRelative');
        const seenAtInput = document.getElementById('seenAtInput');

        // Initialize with current time
        const now = new Date();
        seenAtInput.value = now.toISOString();

        function formatDateTime(date) {
            const days = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
            const months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

            const dayName = days[date.getDay()];
            const day = date.getDate();
            const month = months[date.getMonth()];
            const hours = date.getHours().toString().padStart(2, '0');
            const minutes = date.getMinutes().toString().padStart(2, '0');

            return `${dayName} ${day} ${month} - ${hours}:${minutes}hs`;
        }

        function getRelativeTime(minutesAgo) {
            if (minutesAgo === 0) {
                return 'Justo en este momento';
            } else if (minutesAgo < 60) {
                return `Hace ${minutesAgo} minuto${minutesAgo === 1 ? '' : 's'}`;
            } else if (minutesAgo < 1440) { // Less than 24 hours
                const hours = Math.floor(minutesAgo / 60);
                const remainingMins = minutesAgo % 60;
                if (remainingMins === 0) {
                    return `Hace ${hours} hora${hours === 1 ? '' : 's'}`;
                } else {
                    return `Hace ${hours}h ${remainingMins}m`;
                }
            } else {
                const days = Math.floor(minutesAgo / 1440);
                const hours = Math.floor((minutesAgo % 1440) / 60);
                if (hours === 0) {
                    return `Hace ${days} día${days === 1 ? '' : 's'}`;
                } else {
                    return `Hace ${days}d ${hours}h`;
                }
            }
        }

        function getFreshnessData(minutesAgo) {
            const maxMinutes = 4320; // 72 hours
            const percentage = minutesAgo / maxMinutes; // 0 = now, 1 = 72 hours ago

            // Color transitions: Green (0%) -> Yellow (50%) -> Red (100%)
            let bgGradient, borderColor, textColor, textColorSecondary, indicator, indicatorBg, indicatorText;

            if (percentage < 0.17) { // 0-12 hours: Very fresh (Green)
                bgGradient = 'linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%)';
                borderColor = '#22c55e';
                textColor = '#166534';
                textColorSecondary = '#15803d';
                indicator = qsIcon('dot', 'color: #16a34a') + ' Muy reciente';
                indicatorBg = '#22c55e';
                indicatorText = '#ffffff';
            } else if (percentage < 0.33) { // 12-24 hours: Fresh (Light Green)
                bgGradient = 'linear-gradient(135deg, #ecfccb 0%, #d9f99d 100%)';
                borderColor = '#84cc16';
                textColor = '#3f6212';
                textColorSecondary = '#4d7c0f';
                indicator = qsIcon('dot', 'color: #16a34a') + ' Reciente';
                indicatorBg = '#84cc16';
                indicatorText = '#ffffff';
            } else if (percentage < 0.50) { // 24-36 hours: Moderate (Yellow)
                bgGradient = 'linear-gradient(135deg, #fef9c3 0%, #fef08a 100%)';
                borderColor = '#eab308';
                textColor = '#713f12';
                textColorSecondary = '#854d0e';
                indicator = qsIcon('dot', 'color: #ca8a04') + ' Moderado';
                indicatorBg = '#eab308';
                indicatorText = '#ffffff';
            } else if (percentage < 0.67) { // 36-48 hours: Getting old (Orange)
                bgGradient = 'linear-gradient(135deg, #fed7aa 0%, #fdba74 100%)';
                borderColor = '#f97316';
                textColor = '#7c2d12';
                textColorSecondary = '#9a3412';
                indicator = qsIcon('dot', 'color: #ea580c') + ' Algo antiguo';
                indicatorBg = '#f97316';
                indicatorText = '#ffffff';
            } else if (percentage < 0.83) { // 48-60 hours: Old (Red-Orange)
                bgGradient = 'linear-gradient(135deg, #fecaca 0%, #fca5a5 100%)';
                borderColor = '#ef4444';
                textColor = '#7f1d1d';
                textColorSecondary = '#991b1b';
                indicator = qsIcon('dot', 'color: #dc2626') + ' Antiguo';
                indicatorBg = '#ef4444';
                indicatorText = '#ffffff';
            } else { // 60-72 hours: Very old (Dark Red)
                bgGradient = 'linear-gradient(135deg, #fecaca 0%, #f87171 100%)';
                borderColor = '#dc2626';
                textColor = '#7f1d1d';
                textColorSecondary = '#991b1b';
                indicator = qsIcon('dot', 'color: #dc2626') + ' Muy antiguo';
                indicatorBg = '#dc2626';
                indicatorText = '#ffffff';
            }

            return {
                bgGradient,
                borderColor,
                textColor,
                textColorSecondary,
                indicator,
                indicatorBg,
                indicatorText
            };
        }

        function updateTimeDisplay() {
            const minutesAgo = parseInt(timeSlider.value);
            const selectedDate = new Date(now.getTime() - minutesAgo * 60000); // Subtract minutes in milliseconds

            seenAtInput.value = selectedDate.toISOString();

            if (minutesAgo === 0) {
                timeAbsolute.textContent = 'Ahora';
            } else {
                timeAbsolute.textContent = formatDateTime(selectedDate);
            }

            timeRelative.textContent = getRelativeTime(minutesAgo);

            // Update colors based on freshness
            const freshnessData = getFreshnessData(minutesAgo);
            const timeDisplay = document.getElementById('timeDisplay');
            const timeFreshnessIndicator = document.getElementById('timeFreshnessIndicator');

            timeDisplay.style.background = freshnessData.bgGradient;
            timeDisplay.style.borderColor = freshnessData.borderColor;
            timeAbsolute.style.color = freshnessData.textColor;
            timeRelative.style.color = freshnessData.textColorSecondary;

            timeFreshnessIndicator.innerHTML = freshnessData.indicator;
            timeFreshnessIndicator.style.background = freshnessData.indicatorBg;
            timeFreshnessIndicator.style.color = freshnessData.indicatorText;

            // Update slider thumb color
            timeSlider.style.setProperty('--thumb-color', freshnessData.borderColor);
        }

        timeSlider.addEventListener('input', updateTimeDisplay);

        // Initialize display
        updateTimeDisplay();

        // Progress tracking
        function updateProgress() {
            // Check completion of each step
            const hasPhotos = selectedFiles.length >= 2;
            const manualLocation = document.getElementById('manualLocationInput').value.trim();
            const hasLocation = hasGPS || (manualLocation.length >= 15);

            const speciesSelected = document.querySelector('input[name="pet_species"]:checked') !== null;
            const genderSelected = document.querySelector('input[name="pet_gender"]:checked') !== null;
            const descriptionFilled = document.querySelector('textarea[name="description"]').value.trim().length >= 10;
            const hasDetails = speciesSelected && genderSelected && descriptionFilled;

            // Update step indicators
            const stepPhotos = document.getElementById('step-photos');
            const stepLocation = document.getElementById('step-location');
            const stepTime = document.getElementById('step-time');
            const stepDetails = document.getElementById('step-details');

            if (hasPhotos) {
                stepPhotos.classList.add('completed');
            } else {
                stepPhotos.classList.remove('completed');
            }

            if (hasLocation) {
                stepLocation.classList.add('completed');
            } else {
                stepLocation.classList.remove('completed');
            }

            // Time is always completed (defaults to now)
            stepTime.classList.add('completed');

            if (hasDetails) {
                stepDetails.classList.add('completed');
            } else {
                stepDetails.classList.remove('completed');
            }

            // Calculate percentage (4 steps: photos, location, time, details)
            let completedSteps = 1; // Time is always completed
            if (hasPhotos) completedSteps++;
            if (hasLocation) completedSteps++;
            if (hasDetails) completedSteps++;

            const percentage = Math.round((completedSteps / 4) * 100);

            // Update progress bar
            document.getElementById('progressPercentage').textContent = `${percentage}%`;
            document.getElementById('progressBarFill').style.width = `${percentage}%`;
        }

        // Form validation and submission
        function normalizeText(text) {
            return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }

        function mentionsProvince() {
            const text = document.getElementById('descriptionTextarea').value + ' '
                + document.getElementById('manualLocationInput').value;

            return PROVINCE_PATTERN.test(normalizeText(text));
        }

        function getMissingFields() {
            const manualLocation = document.getElementById('manualLocationInput').value.trim();
            const description = document.getElementById('descriptionTextarea').value.trim();
            const missing = [];

            if (selectedFiles.length < 2) {
                missing.push({
                    key: 'photos',
                    label: selectedFiles.length === 0 ? 'Al menos 2 fotos' : 'Una foto más (mínimo 2)',
                    card: 'photosCard',
                    error: 'photosError',
                });
            }
            if (!hasGPS && manualLocation.length < 15) {
                missing.push({ key: 'location', label: 'Dónde la viste', card: 'locationCard', error: 'locationError' });
            }
            if (!document.querySelector('input[name="pet_species"]:checked')) {
                missing.push({ key: 'species', label: 'Si es perro o gato', card: 'detailsCard', error: 'speciesError', field: 'speciesPicker' });
            }
            if (!document.querySelector('input[name="pet_gender"]:checked')) {
                missing.push({ key: 'gender', label: 'El sexo (o "No estoy seguro/a")', card: 'detailsCard', error: 'genderError', field: 'genderPicker' });
            }
            if (description.length < 10) {
                missing.push({
                    key: 'description',
                    label: description.length === 0 ? 'La descripción' : `La descripción (faltan ${10 - description.length} caracteres)`,
                    card: 'detailsCard',
                    error: 'descriptionError',
                    field: 'descriptionTextarea',
                });
            }

            if (document.getElementById('canHoldSoonToggle').checked) {
                if (document.getElementById('holderNameInput').value.trim() === '') {
                    missing.push({ key: 'holder_name', label: 'Tu nombre', card: 'urgencyCard', error: 'holderNameError', field: 'holderNameInput' });
                }
                if (!/^\+?[\d\s().-]{8,}$/.test(document.getElementById('holderPhoneInput').value.trim())) {
                    missing.push({ key: 'holder_phone', label: 'Tu teléfono', card: 'urgencyCard', error: 'holderPhoneError', field: 'holderPhoneInput' });
                }
            }

            return missing;
        }

        function renderValidationState() {
            const missing = getMissingFields();
            const submitBtn = document.getElementById('submitBtn');
            const summary = document.getElementById('missingSummary');
            const list = document.getElementById('missingSummaryList');

            submitBtn.classList.toggle('is-incomplete', missing.length > 0);

            list.innerHTML = '';
            missing.forEach(item => {
                const li = document.createElement('li');
                const link = document.createElement('button');
                link.type = 'button';
                link.textContent = item.label;
                link.addEventListener('click', () => focusMissingField(item));
                li.appendChild(link);
                list.appendChild(li);
            });
            summary.classList.toggle('visible', missing.length > 0);
            summary.classList.toggle('alert', submitAttempted && missing.length > 0);

            const missingKeys = missing.map(item => item.key);
            const allChecks = [
                { key: 'photos', card: 'photosCard', error: 'photosError' },
                { key: 'location', card: 'locationCard', error: 'locationError' },
                { key: 'species', card: 'detailsCard', error: 'speciesError', field: 'speciesPicker' },
                { key: 'gender', card: 'detailsCard', error: 'genderError', field: 'genderPicker' },
                { key: 'description', card: 'detailsCard', error: 'descriptionError', field: 'descriptionTextarea' },
                { key: 'holder_name', card: 'urgencyCard', error: 'holderNameError', field: 'holderNameInput' },
                { key: 'holder_phone', card: 'urgencyCard', error: 'holderPhoneError', field: 'holderPhoneInput' },
            ];
            const cardsWithErrors = new Set();

            allChecks.forEach(check => {
                const show = submitAttempted && missingKeys.includes(check.key);
                document.getElementById(check.error).classList.toggle('visible', show);
                if (check.field) {
                    document.getElementById(check.field).classList.toggle('invalid', show);
                }
                if (show) {
                    cardsWithErrors.add(check.card);
                }
            });
            ['photosCard', 'locationCard', 'detailsCard', 'urgencyCard'].forEach(card => {
                document.getElementById(card).classList.toggle('has-error', cardsWithErrors.has(card));
            });

            renderLocalityNudge();

            return missing;
        }

        function renderLocalityNudge() {
            const nudge = document.getElementById('localityNudge');
            const text = document.getElementById('localityNudgeText');
            const hasProvince = mentionsProvince();

            nudge.classList.toggle('ok', hasProvince);
            nudge.classList.toggle('warn', !hasProvince && localityNudgeAcknowledged);

            if (hasProvince) {
                text.innerHTML = qsIcon('check') + ' ¡Genial! Mencionaste la provincia. Si podés, sumá también la <strong>ciudad o barrio</strong>.';
            } else if (localityNudgeAcknowledged) {
                text.innerHTML = qsIcon('alert') + ' <strong>No encontramos la ciudad y provincia.</strong> Sin eso es muy difícil que la familia vea tu reporte. Agregalas acá, o tocá <strong>enviar</strong> otra vez para enviarlo igual.';
            } else {
                text.innerHTML = qsIcon('building') + ' <strong>Muy importante:</strong> mencioná la <strong>ciudad o localidad y la provincia</strong> (ej: "en Ramos Mejía, Buenos Aires"). Así la familia que la busca la encuentra.';
            }
        }

        function focusMissingField(item) {
            const target = document.getElementById(item.field || item.card);
            (target || document.getElementById(item.card)).scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (target && (target.tagName === 'TEXTAREA' || target.tagName === 'INPUT')) {
                setTimeout(() => target.focus({ preventScroll: true }), 400);
            }
        }

        function checkFormValidity() {
            renderValidationState();
            updateProgress();
        }

        // Add progress tracking listeners to form fields
        document.querySelectorAll('input[name="pet_species"]').forEach(input => {
            input.addEventListener('change', checkFormValidity);
        });

        document.querySelectorAll('input[name="pet_gender"]').forEach(input => {
            input.addEventListener('change', checkFormValidity);
        });

        document.querySelector('textarea[name="description"]').addEventListener('input', function() {
            const length = this.value.trim().length;
            document.getElementById('descriptionCounter').textContent = length >= 10
                ? `${this.value.length}/1000`
                : `${length}/10 caracteres mínimos`;
            checkFormValidity();
        });

        // Initialize progress on page load
        checkFormValidity();

        // Upload tips rotation
        let uploadTipInterval = null;
        let currentUploadTip = 0;

        function startUploadTipsRotation() {
            const uploadTips = document.querySelectorAll('.upload-tip-content');
            const totalUploadTips = uploadTips.length;

            if (uploadTipInterval) {
                clearInterval(uploadTipInterval);
            }

            uploadTipInterval = setInterval(() => {
                // Fade out current tip
                uploadTips[currentUploadTip].classList.remove('active');

                // Move to next tip
                currentUploadTip = (currentUploadTip + 1) % totalUploadTips;

                // Fade in next tip
                uploadTips[currentUploadTip].classList.add('active');
            }, 3500); // Rotate every 3.5 seconds
        }

        function stopUploadTipsRotation() {
            if (uploadTipInterval) {
                clearInterval(uploadTipInterval);
                uploadTipInterval = null;
            }
        }

        // Typing animation for description placeholder
        const descriptionTextarea = document.getElementById('descriptionTextarea');
        const placeholderExamples = [
            "Ej: Perro mediano marrón con el pecho blanco. Collar rojo sin chapita. En Av. Corrientes y Callao, CABA. Iba hacia el Obelisco, asustado, pero se dejó acercar.",
            "Ej: Gato negro con una mancha blanca en la frente, ojos verdes. Collar azul con cascabel. Debajo de un auto en Defensa al 1000, San Telmo, CABA. Maullaba y no se dejaba agarrar.",
            "Ej: Perra grande color arena, pelo corto. Collar verde con chapita plateada. En la Costanera de Vicente López, Buenos Aires. Corría hacia el norte y renqueaba de la pata trasera.",
            "Ej: Perro chico tipo caniche beige, pelo enrulado. Sin collar. En Rivadavia y Pueyrredón, Once, CABA. Ladraba a la gente y parecía perdido.",
            "Ej: Perro mestizo blanco y negro tipo border collie. Correa colgando, sin chapita. En Av. Santa Fe y Plaza Italia, Palermo, CABA. Muy amigable, iba hacia Av. Las Heras.",
            "Ej: Perra chica tipo yorkshire, marrón dorado. Moño rosa, sin collar. En el Parque Centenario, Caballito, CABA, cerca de los juegos. Temblaba y se dejó alzar."
        ];

        let currentExampleIndex = 0;
        let currentCharIndex = 0;
        let isTyping = true;
        let typingTimeout;
        let pauseTimeout;
        let isUserTyping = false;

        function typeNextChar() {
            if (isUserTyping || descriptionTextarea.value.length > 0) {
                // Stop animation if user starts typing
                return;
            }

            const currentExample = placeholderExamples[currentExampleIndex];

            if (isTyping) {
                // Typing forward
                if (currentCharIndex < currentExample.length) {
                    descriptionTextarea.placeholder = currentExample.substring(0, currentCharIndex + 1);
                    currentCharIndex++;
                    typingTimeout = setTimeout(typeNextChar, 30); // Type speed: 30ms per character
                } else {
                    // Finished typing, pause before erasing
                    isTyping = false;
                    pauseTimeout = setTimeout(typeNextChar, 3000); // Pause for 3 seconds
                }
            } else {
                // Erasing backward
                if (currentCharIndex > 0) {
                    currentCharIndex--;
                    descriptionTextarea.placeholder = currentExample.substring(0, currentCharIndex);
                    typingTimeout = setTimeout(typeNextChar, 15); // Erase speed: 15ms per character
                } else {
                    // Finished erasing, move to next example
                    isTyping = true;
                    currentExampleIndex = (currentExampleIndex + 1) % placeholderExamples.length;
                    pauseTimeout = setTimeout(typeNextChar, 500); // Short pause before next example
                }
            }
        }

        // Start typing animation
        typeNextChar();

        // Stop animation when user focuses or types
        descriptionTextarea.addEventListener('focus', function() {
            isUserTyping = true;
            clearTimeout(typingTimeout);
            clearTimeout(pauseTimeout);
            if (descriptionTextarea.value.length === 0) {
                descriptionTextarea.placeholder = 'Cómo es · collar o chapita · dónde estaba (calle, ciudad, provincia) · qué hacía y hacia dónde iba';
            }
        });

        descriptionTextarea.addEventListener('input', function() {
            isUserTyping = true;
            clearTimeout(typingTimeout);
            clearTimeout(pauseTimeout);
        });

        // Resume animation when user leaves field empty
        descriptionTextarea.addEventListener('blur', function() {
            if (descriptionTextarea.value.length === 0) {
                isUserTyping = false;
                currentCharIndex = 0;
                isTyping = true;
                setTimeout(typeNextChar, 1000); // Resume after 1 second
            }
        });

        document.getElementById('quickSightingForm').addEventListener('submit', function(e) {
            e.preventDefault();

            submitAttempted = true;
            const missing = renderValidationState();
            if (missing.length > 0) {
                focusMissingField(missing[0]);
                return;
            }

            if (!mentionsProvince() && !localityNudgeAcknowledged) {
                localityNudgeAcknowledged = true;
                renderLocalityNudge();
                focusMissingField({ card: 'detailsCard', field: 'descriptionTextarea' });
                return;
            }

            // Calculate and store completion time
            const completionTimeSeconds = getCompletionTime();
            document.getElementById('formCompletionTime').value = completionTimeSeconds;

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = qsIcon('loader') + ' Enviando...';

            // Show upload overlay
            const uploadOverlay = document.getElementById('uploadOverlay');
            const uploadProgressBarFill = document.getElementById('uploadProgressBarFill');
            const uploadPercentage = document.getElementById('uploadPercentage');
            const uploadStatus = document.getElementById('uploadStatus');
            const uploadCompletionTimeValue = document.getElementById('uploadCompletionTimeValue');
            const uploadCompletionTimeText = document.querySelector('.upload-completion-time-text');

            // Display completion time with dynamic message
            uploadCompletionTimeText.innerHTML = getCompletionMessage(completionTimeSeconds);
            uploadCompletionTimeValue.textContent = formatCompletionTime(completionTimeSeconds);

            uploadOverlay.classList.add('active');

            // Start rotating tips
            startUploadTipsRotation();

            const formData = new FormData(this);

            // Remove the file input files and add our selected files
            formData.delete('photos[]');
            selectedFiles.forEach(file => {
                formData.append('photos[]', file);
            });

            // Use XMLHttpRequest for upload progress tracking
            const xhr = new XMLHttpRequest();

            // Track upload progress
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    const percentComplete = Math.round((e.loaded / e.total) * 100);

                    uploadProgressBarFill.style.width = percentComplete + '%';
                    uploadPercentage.textContent = percentComplete + '%';

                    if (percentComplete < 100) {
                        uploadStatus.textContent = `Subiendo ${Math.round(e.loaded / 1024)}KB de ${Math.round(e.total / 1024)}KB`;
                    } else {
                        uploadStatus.textContent = 'Procesando tu reporte...';
                    }
                }
            });

            // Handle completion
            xhr.addEventListener('load', function() {
                if (xhr.status === 200) {
                    try {
                        const data = JSON.parse(xhr.responseText);

                        if (data.status === 'OK') {
                            stopUploadTipsRotation();
                            uploadPercentage.textContent = '100%';
                            uploadStatus.textContent = '¡Listo! Redirigiendo...';
                            setTimeout(() => {
                                window.location.href = data.redirect;
                            }, 500);
                        } else {
                            stopUploadTipsRotation();
                            uploadOverlay.classList.remove('active');
                            alert('Hubo un problema al enviar el reporte. Por favor, intentá nuevamente.');
                            submitBtn.disabled = false;
                            submitBtn.textContent = submitBtn.dataset.label;
                        }
                    } catch (error) {
                        console.error('Parse error:', error);
                        stopUploadTipsRotation();
                        uploadOverlay.classList.remove('active');
                        alert('Hubo un error al procesar la respuesta. Por favor, intentá nuevamente.');
                        submitBtn.disabled = false;
                        submitBtn.textContent = submitBtn.dataset.label;
                    }
                } else {
                    stopUploadTipsRotation();
                    uploadOverlay.classList.remove('active');
                    alert('Error al enviar el reporte. Código: ' + xhr.status);
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.dataset.label;
                }
            });

            // Handle errors
            xhr.addEventListener('error', function() {
                stopUploadTipsRotation();
                uploadOverlay.classList.remove('active');
                alert('No pudimos enviar el reporte. Revisá tu conexión y volvé a intentar.');
                submitBtn.disabled = false;
                submitBtn.textContent = submitBtn.dataset.label;
            });

            // Send request
            xhr.open('POST', '{{ route("quick-sighting.store") }}');
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('input[name="_token"]').value);
            xhr.send(formData);
        });
    </script>
</body>
</html>
