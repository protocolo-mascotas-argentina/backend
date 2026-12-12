<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {!! SEO::generate(true) !!}
    <style @cspNonce>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            padding: 0;
            margin: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        .header {
            background: white;
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        h1 {
            margin: 0 0 8px 0;
            color: #1f2937;
            font-size: 28px;
        }
        .subtitle {
            color: #6b7280;
            margin: 0;
            font-size: 15px;
        }
        .reports-list {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .reports-list ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .reports-list li {
            border-bottom: 1px solid #e5e7eb;
            padding: 0;
        }
        .reports-list li:last-child {
            border-bottom: none;
        }
        .report-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 12px;
            text-decoration: none;
            color: #1f2937;
            transition: background-color 0.2s;
            border-radius: 6px;
        }
        .report-link:hover {
            background-color: #f3f4f6;
        }
        .report-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .report-icon {
            font-size: 24px;
        }
        .report-details h2 {
            margin: 0;
            font-size: 16px;
            color: #1f2937;
            font-weight: 600;
        }
        .report-details p {
            margin: 4px 0 0 0;
            font-size: 13px;
            color: #6b7280;
        }
        .report-arrow {
            color: #9ca3af;
            font-size: 20px;
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .back-link {
            display: inline-block;
            margin-top: 16px;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 6px;
            border: 1px solid rgba(255,255,255,0.3);
            transition: background 0.2s;
        }
        .back-link:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 20px 12px;
            }
            .header {
                padding: 20px;
                margin-bottom: 16px;
            }
            h1 {
                font-size: 22px;
            }
            .subtitle {
                font-size: 14px;
            }
            .reports-list {
                padding: 16px;
            }
            .report-link {
                padding: 12px 8px;
            }
            .report-icon {
                font-size: 20px;
            }
            .report-details h2 {
                font-size: 15px;
            }
            .report-details p {
                font-size: 12px;
            }
            .report-arrow {
                font-size: 16px;
            }
            .empty-state {
                padding: 30px 20px;
            }
            .empty-state-icon {
                font-size: 36px;
            }
            .back-link {
                padding: 8px 16px;
                font-size: 14px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 16px 8px;
            }
            .header {
                padding: 16px;
                border-radius: 8px;
            }
            h1 {
                font-size: 20px;
            }
            .reports-list {
                padding: 12px;
                border-radius: 8px;
            }
            .report-info {
                gap: 8px;
            }
            .report-icon {
                font-size: 18px;
            }
            .report-details h2 {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <!-- Breadcrumb for SEO -->
    <nav aria-label="breadcrumb" style="display: none;">
        <ol itemscope itemtype="https://schema.org/BreadcrumbList">
            <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <a itemprop="item" href="{{ url('/') }}">
                    <span itemprop="name">Inicio</span>
                </a>
                <meta itemprop="position" content="1" />
            </li>
            <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <span itemprop="name">Partes Semanales</span>
                <meta itemprop="position" content="2" />
            </li>
        </ol>
    </nav>

    <main class="container">
        <header class="header">
            <h1>📊 Partes Semanales</h1>
            <p class="subtitle">Reportes históricos de búsquedas activas de Misión Mascota</p>
        </header>

        <section class="reports-list" aria-label="Lista de reportes semanales">
            <ul role="list">
                @forelse ($reports as $report)
                    <li>
                        <a href="{{ $report['url'] }}" class="report-link" aria-label="Ver parte de la semana {{ str_pad($report['week'], 2, '0', STR_PAD_LEFT) }}">
                            <div class="report-info">
                                <div class="report-icon" aria-hidden="true">📄</div>
                                <div class="report-details">
                                    <h2>Parte Semana {{ str_pad($report['week'], 2, '0', STR_PAD_LEFT) }}</h2>
                                    <p>{{ $report['filename'] }}.html</p>
                                </div>
                            </div>
                            <div class="report-arrow" aria-hidden="true">→</div>
                        </a>
                    </li>
                @empty
                    <li class="empty-state">
                        <div class="empty-state-icon" aria-hidden="true">📭</div>
                        <p>No hay partes disponibles todavía.</p>
                        <p style="font-size: 13px; margin-top: 8px;">Los reportes se generan semanalmente con el comando:<br><code style="background: #f3f4f6; padding: 4px 8px; border-radius: 4px;">php artisan report:weekly-pets-html</code></p>
                    </li>
                @endforelse
            </ul>
        </section>

        <nav style="text-align: center;">
            <a href="/" class="back-link">← Volver al inicio</a>
        </nav>
    </main>
</body>
</html>
