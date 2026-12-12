<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Anual {{ $year }} - Misión Mascota</title>
    <style @cspNonce>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
        }

        .header {
            text-align: center;
            padding: 30px 0;
            border-bottom: 3px solid #4f46e5;
            margin-bottom: 40px;
        }

        .header h1 {
            font-size: 2.5em;
            color: #4f46e5;
            margin-bottom: 10px;
        }

        .header .subtitle {
            font-size: 1.2em;
            color: #666;
        }

        .header .date {
            font-size: 0.9em;
            color: #999;
            margin-top: 10px;
        }

        .section {
            margin-bottom: 50px;
        }

        .section-title {
            font-size: 1.8em;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title .icon {
            font-size: 1.2em;
        }

        .insight-box {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            border-left: 4px solid #6366f1;
            color: #4b5563;
            line-height: 1.6;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #667eea;
            color: white;
            padding: 25px;
            border-radius: 10px;
        }

        .stat-card.red {
            background: #ef4444;
        }

        .stat-card.green {
            background: #10b981;
        }

        .stat-card.pink {
            background: #ec4899;
        }

        .stat-card.blue {
            background: #3b82f6;
        }

        .stat-card.yellow {
            background: #f59e0b;
        }

        .stat-card.purple {
            background: #8b5cf6;
        }

        .stat-card.cyan {
            background: #06b6d4;
        }

        .stat-label {
            font-size: 0.9em;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 2.5em;
            font-weight: bold;
        }

        .stat-subvalue {
            font-size: 0.85em;
            opacity: 0.85;
            margin-top: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }

        thead {
            background: #4f46e5;
            color: white;
        }

        th, td {
            padding: 15px;
            text-align: left;
        }

        tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        tbody tr:hover {
            background: #f3f4f6;
        }

        .placeholder {
            color: #9ca3af;
            font-style: italic;
        }

        .highlights-list {
            background: #f9fafb;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
        }

        .highlight-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 15px;
            margin-bottom: 10px;
            background: white;
            border-radius: 8px;
            border-left: 4px solid #4f46e5;
            transition: transform 0.2s;
        }

        .highlight-item:hover {
            transform: translateX(5px);
        }

        .highlight-bullet {
            font-size: 1.3em;
            flex-shrink: 0;
        }

        .highlight-text {
            font-size: 1.05em;
            color: #374151;
            line-height: 1.6;
        }

        .sponsors-section {
            margin-top: 30px;
        }

        .sponsors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            padding: 20px;
        }

        .sponsor-card {
            background: #f9fafb;
            padding: 25px;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            text-align: center;
            transition: all 0.3s;
        }

        .sponsor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            border-color: #4f46e5;
        }

        .sponsor-logo {
            margin-bottom: 15px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sponsor-logo img {
            max-width: 100%;
            max-height: 80px;
            object-fit: contain;
        }

        .sponsor-name {
            font-weight: 600;
            color: #374151;
            font-size: 1em;
        }

        .footer {
            text-align: center;
            padding: 30px 0;
            border-top: 2px solid #e5e7eb;
            margin-top: 50px;
            color: #666;
            font-size: 0.9em;
        }

        .chart-block + .chart-block {
            margin-top: 60px;
        }

        .chart-title {
            font-size: 1.3em;
            color: #333;
            margin-bottom: 20px;
        }

        .chart-caption {
            color: #666;
            margin-bottom: 20px;
        }

        .gender-chart {
            margin-top: 40px;
        }

        .gender-chart-canvas {
            max-width: 400px;
            margin: 0 auto;
        }

        @page {
            size: A4;
            margin: 12mm;
        }

        @media print {
            body {
                background: white;
                padding: 0;
                font-size: 10pt;
                line-height: 1.35;
            }

            .container {
                max-width: none;
                padding: 0;
                border: none;
                border-radius: 0;
            }

            .header {
                padding: 0 0 8px;
                margin-bottom: 12px;
                border-bottom-width: 2px;
            }

            .header img {
                max-width: 140px !important;
                margin-bottom: 4px !important;
            }

            .header h1 {
                font-size: 1.6em;
                margin-bottom: 2px;
            }

            .header .subtitle {
                font-size: 1em;
            }

            .header .date {
                margin-top: 2px;
                font-size: 0.8em;
            }

            .section {
                margin-bottom: 14px;
            }

            .section-title {
                font-size: 1.2em;
                margin-bottom: 6px;
                padding-bottom: 3px;
                border-bottom-width: 1px;
                gap: 6px;
                break-after: avoid;
                page-break-after: avoid;
            }

            .section-title .icon {
                font-size: 1em;
            }

            .insight-box {
                background: none;
                padding: 2px 0 2px 8px;
                margin-bottom: 6px;
                border-left-width: 2px;
                border-radius: 0;
                line-height: 1.35;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
                gap: 6px;
                margin-bottom: 6px;
            }

            .stat-card {
                background: none;
                color: #111;
                padding: 4px 8px;
                border: 1px solid #d1d5db;
                border-left: 4px solid #667eea;
                border-radius: 4px;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .stat-card.red { background: none; border-left-color: #ef4444; }
            .stat-card.green { background: none; border-left-color: #10b981; }
            .stat-card.pink { background: none; border-left-color: #ec4899; }
            .stat-card.blue { background: none; border-left-color: #3b82f6; }
            .stat-card.yellow { background: none; border-left-color: #f59e0b; }
            .stat-card.purple { background: none; border-left-color: #8b5cf6; }
            .stat-card.cyan { background: none; border-left-color: #06b6d4; }

            .stat-label {
                font-size: 0.8em;
                margin-bottom: 0;
                color: #4b5563;
            }

            .stat-value {
                font-size: 1.5em;
                line-height: 1.2;
            }

            .stat-subvalue {
                font-size: 0.75em;
                margin-top: 0;
                color: #6b7280;
            }

            table {
                margin: 4px 0;
                border-width: 1px;
                border-radius: 0;
            }

            thead {
                background: none;
                color: #111;
                border-bottom: 2px solid #4f46e5;
            }

            th, td {
                padding: 2px 8px;
            }

            tbody tr:nth-child(even) {
                background: none;
            }

            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .charts-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .chart-block,
            .gender-chart {
                min-width: 0;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            canvas {
                max-width: 100% !important;
                height: auto !important;
            }

            .chart-block + .chart-block {
                margin-top: 0;
            }

            .chart-title {
                font-size: 1em;
                margin-bottom: 0;
            }

            .chart-caption {
                font-size: 0.8em;
                margin-bottom: 4px;
            }

            .gender-chart {
                margin-top: 8px;
            }

            .gender-chart-canvas {
                max-width: 170px;
            }

            .highlights-list {
                background: none;
                padding: 0;
                border: none;
                border-radius: 0;
            }

            .highlight-item {
                gap: 6px;
                padding: 1px 0;
                margin-bottom: 0;
                background: none;
                border-left: none;
                border-radius: 0;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .highlight-bullet {
                font-size: 1em;
            }

            .highlight-text {
                font-size: 1em;
                line-height: 1.35;
            }

            .sponsors-section {
                margin-top: 6px;
            }

            .sponsors-section h3 {
                margin-bottom: 6px !important;
                font-size: 1em !important;
            }

            .sponsors-grid {
                grid-template-columns: repeat(auto-fit, minmax(90px, 1fr));
                gap: 6px;
                padding: 0;
            }

            .sponsor-card {
                background: none;
                padding: 4px;
                border-width: 1px;
                border-radius: 4px;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .sponsor-logo {
                height: 36px;
                margin-bottom: 2px;
            }

            .sponsor-logo img {
                max-height: 36px;
            }

            .sponsor-name {
                font-size: 0.8em;
            }

            .footer {
                padding: 6px 0 0;
                margin-top: 10px;
                border-top-width: 1px;
                font-size: 0.75em;
            }
        }

        @media screen and (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 1.8em;
            }

            .stat-value {
                font-size: 2em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <img src="{{ asset('img/logo/misionmascota-logo-horizontal.png') }}" alt="Misión Mascota" style="max-width: 300px; margin-bottom: 20px;">
            <h1>🎉 Reporte Anual {{ $year }}</h1>
            <div class="subtitle">Misión Mascota - Reuniendo Familias</div>
            <div class="date">Generado el {{ now()->format('d/m/Y H:i') }}</div>
        </div>

        <!-- PROYECTO -->
        <section class="section">
            <h2 class="section-title">
                <span class="icon">🚀</span>
                Proyecto
            </h2>

            @if(!empty($data['insights']['proyecto']))
            <div class="insight-box">
                {{ $data['insights']['proyecto'] }}
            </div>
            @endif

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Días Funcionando</div>
                    <div class="stat-value">{{ number_format($data['proyecto']['dias_funcionando']) }}</div>
                    <div class="stat-subvalue">Desde {{ $data['proyecto']['fecha_inicio'] }}</div>
                </div>

                <div class="stat-card pink">
                    <div class="stat-label">Testimonios Recibidos</div>
                    <div class="stat-value">{{ number_format($data['proyecto']['testimonios']) }}</div>
                    <div class="stat-subvalue">En {{ $year }}</div>
                </div>
            </div>
        </section>

        <!-- COMUNIDAD -->
        <section class="section">
            <h2 class="section-title">
                <span class="icon">👥</span>
                Comunidad
            </h2>

            @if(!empty($data['insights']['comunidad']))
            <div class="insight-box">
                {{ $data['insights']['comunidad'] }}
            </div>
            @endif

            <div class="stats-grid">
                <div class="stat-card green">
                    <div class="stat-label">Total de Usuarios</div>
                    <div class="stat-value">{{ number_format($data['comunidad']['total_usuarios']) }}</div>
                </div>

                <div class="stat-card blue">
                    <div class="stat-label">Nuevos en {{ $year }}</div>
                    <div class="stat-value">{{ number_format($data['comunidad']['nuevos_usuarios']) }}</div>
                </div>

                <div class="stat-card yellow">
                    <div class="stat-label">Usuarios Activos</div>
                    <div class="stat-value">{{ number_format($data['comunidad']['usuarios_activos']) }}</div>
                </div>

                <div class="stat-card purple">
                    <div class="stat-label">Perfiles Completos</div>
                    <div class="stat-value">{{ number_format($data['comunidad']['perfiles_completos']) }}</div>
                </div>
            </div>
        </section>

        <!-- PUBLICACIONES -->
        <section class="section">
            <h2 class="section-title">
                <span class="icon">📝</span>
                Publicaciones
            </h2>

            @if(!empty($data['insights']['publicaciones']))
            <div class="insight-box">
                {{ $data['insights']['publicaciones'] }}
            </div>
            @endif

            <div class="stats-grid">
                <div class="stat-card red">
                    <div class="stat-label">Perdidas</div>
                    <div class="stat-value">{{ number_format($data['publicaciones']['perdidas']) }}</div>
                    <div class="stat-subvalue">Mascotas perdidas</div>
                </div>

                <div class="stat-card green">
                    <div class="stat-label">Encontradas</div>
                    <div class="stat-value">{{ number_format($data['publicaciones']['encontradas']) }}</div>
                    <div class="stat-subvalue">Mascotas encontradas</div>
                </div>

                <div class="stat-card pink">
                    <div class="stat-label">Reencuentros</div>
                    <div class="stat-value">{{ number_format($data['publicaciones']['reencuentros']) }}</div>
                    <div class="stat-subvalue">Familias reunidas</div>
                </div>

                <div class="stat-card blue">
                    <div class="stat-label">Avistajes</div>
                    <div class="stat-value">{{ number_format($data['publicaciones']['avistajes_rapidos']) }}</div>
                    <div class="stat-subvalue">Avistajes rápidos</div>
                </div>
            </div>
        </section>

        <!-- MONTHLY CHARTS -->
        <section class="section">
            <h2 class="section-title">
                <span class="icon">📊</span>
                Evolución Mensual
            </h2>

            <div class="charts-row">
                <!-- Monthly Reporting Chart -->
                <div class="chart-block">
                    <h3 class="chart-title">Reportes por Mes</h3>
                    <p class="chart-caption">Comparación de mascotas perdidas vs. mascotas encontradas y avistadas</p>
                    <canvas id="monthlyReportingChart" style="max-height: 400px;"></canvas>
                </div>

                <!-- Monthly Reunited Chart -->
                <div class="chart-block">
                    <h3 class="chart-title">Reencuentros por Mes</h3>
                    <p class="chart-caption">Familias reunidas mes a mes</p>
                    <canvas id="monthlyReunitedChart" style="max-height: 300px;"></canvas>
                </div>
            </div>
        </section>

        <!-- GEOGRAFÍA -->
        @if(!empty($data['geografia']['top_provincias']))
        <section class="section">
            <h2 class="section-title">
                <span class="icon">🗺️</span>
                Geografía
            </h2>

            @if(!empty($data['insights']['geografia']))
            <div class="insight-box">
                {{ $data['insights']['geografia'] }}
            </div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Provincia</th>
                        <th>Publicaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($data['geografia']['top_provincias'] as $index => $provincia)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $provincia['province'] ?? 'N/D' }}</td>
                        <td><strong>{{ $provincia['count'] }}</strong></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
        @endif

        <!-- MASCOTAS -->
        <section class="section">
            <h2 class="section-title">
                <span class="icon">🐾</span>
                Mascotas
            </h2>

            @if(!empty($data['insights']['mascotas']))
            <div class="insight-box">
                {{ $data['insights']['mascotas'] }}
            </div>
            @endif

            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">Total de Perros</div>
                    <div class="stat-value">{{ number_format($data['mascotas']['total_perros']) }}</div>
                    <div class="stat-subvalue">🐶 Publicaciones de perros</div>
                </div>

                <div class="stat-card purple">
                    <div class="stat-label">Total de Gatos</div>
                    <div class="stat-value">{{ number_format($data['mascotas']['total_gatos']) }}</div>
                    <div class="stat-subvalue">🐱 Publicaciones de gatos</div>
                </div>

                @if($data['mascotas']['tiempo_promedio_reporte_perdidas'] !== null)
                <div class="stat-card">
                    <div class="stat-label">Tiempo Promedio Reporte</div>
                    <div class="stat-value">{{ $data['mascotas']['tiempo_promedio_reporte_perdidas'] }}</div>
                    <div class="stat-subvalue">días (mascotas perdidas)</div>
                </div>
                @endif

                @if($data['mascotas']['tiempo_promedio_reporte_encontradas'] !== null)
                <div class="stat-card green">
                    <div class="stat-label">Tiempo Promedio Reporte</div>
                    <div class="stat-value">{{ $data['mascotas']['tiempo_promedio_reporte_encontradas'] }}</div>
                    <div class="stat-subvalue">días (mascotas encontradas)</div>
                </div>
                @endif
            </div>

            <!-- Gender Distribution Chart -->
            <div class="gender-chart">
                <h3 class="chart-title">Distribución por Género</h3>
                <div class="gender-chart-canvas">
                    <canvas id="genderChart"></canvas>
                </div>
            </div>
        </section>

        <!-- SOSTENIBILIDAD -->
        <section class="section">
            <h2 class="section-title">
                <span class="icon">🛟</span>
                Sostenibilidad
            </h2>

            @if(!empty($data['insights']['sostenibilidad']))
            <div class="insight-box">
                {{ $data['insights']['sostenibilidad'] }}
            </div>
            @endif

            <div class="stats-grid">
                <div class="stat-card yellow">
                    <div class="stat-label">Cafecitos Recibidos</div>
                    @if($data['sostenibilidad']['cafecitos_recibidos'] !== null)
                    <div class="stat-value">{{ number_format($data['sostenibilidad']['cafecitos_recibidos']) }}</div>
                    @else
                    <div class="stat-value placeholder">-</div>
                    <div class="stat-subvalue">Pendiente de implementar</div>
                    @endif
                </div>

                <div class="stat-card purple">
                    <div class="stat-label">Locales con Calcos</div>
                    @if($data['sostenibilidad']['locales_con_calcos'] !== null)
                    <div class="stat-value">{{ number_format($data['sostenibilidad']['locales_con_calcos']) }}</div>
                    @else
                    <div class="stat-value placeholder">-</div>
                    <div class="stat-subvalue">Pendiente de implementar</div>
                    @endif
                </div>

                <div class="stat-card cyan">
                    <div class="stat-label">Sponsors</div>
                    <div class="stat-value">{{ number_format($data['sostenibilidad']['sponsors']) }}</div>
                    <div class="stat-subvalue">Anunciantes en la plataforma</div>
                </div>
            </div>
        </section>

        <!-- HIGHLIGHTS DEL AÑO -->
        @if(!empty($data['insights']['year_highlights']) && count($data['insights']['year_highlights']) > 0)
        <section class="section">
            <h2 class="section-title">
                <span class="icon">✨</span>
                Highlights del Año
            </h2>

            <div class="highlights-list">
                @foreach($data['insights']['year_highlights'] as $highlight)
                    @if(!empty($highlight))
                    <div class="highlight-item">
                        <span class="highlight-bullet">🎯</span>
                        <span class="highlight-text">{{ $highlight }}</span>
                    </div>
                    @endif
                @endforeach
            </div>
        </section>
        @endif

        <!-- AGRADECIMIENTOS -->
        @if(!empty($data['insights']['agradecimientos_comment']) || (!empty($data['insights']['sponsors']) && count($data['insights']['sponsors']) > 0))
        <section class="section">
            <h2 class="section-title">
                <span class="icon">🙏</span>
                Agradecimientos
            </h2>

            @if(!empty($data['insights']['agradecimientos_comment']))
            <div class="insight-box">
                {{ $data['insights']['agradecimientos_comment'] }}
            </div>
            @endif

            @if(!empty($data['insights']['sponsors']) && count($data['insights']['sponsors']) > 0)
            <div class="sponsors-section">
                <h3 style="text-align: center; margin-bottom: 30px; color: #666; font-size: 1.2em;">Agradecemos su apoyo</h3>
                <div class="sponsors-grid">
                    @foreach($data['insights']['sponsors'] as $sponsor)
                        @if(!empty($sponsor['name']))
                        <div class="sponsor-card">
                            @if(!empty($sponsor['logo']) && $sponsor['logoExists'])
                                <div class="sponsor-logo">
                                    <img src="data:image/{{ pathinfo($sponsor['logo'], PATHINFO_EXTENSION) }};base64,{{ base64_encode(file_get_contents($sponsor['logoPath'])) }}" alt="{{ $sponsor['name'] }}">
                                </div>
                            @endif
                            <div class="sponsor-name">{{ $sponsor['name'] }}</div>
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>
            @endif
        </section>
        @endif

        <!-- Footer -->
        <div class="footer">
            <p><strong>Misión Mascota</strong> - Plataforma de Reunificación de Mascotas</p>
            <p>© {{ $year }} Todos los derechos reservados</p>
        </div>
    </div>

    <!-- Chart.js -->
    <script @cspNonce src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script @cspNonce>
        // Gender Distribution Pie Chart
        const ctx = document.getElementById('genderChart');

        const maleCount = {{ $data['mascotas']['genero_macho'] }};
        const femaleCount = {{ $data['mascotas']['genero_hembra'] }};
        const undeterminedCount = {{ $data['mascotas']['genero_indeterminado'] }};

        const chartData = {
            labels: ['Machos', 'Hembras'],
            datasets: [{
                data: [maleCount, femaleCount],
                backgroundColor: [
                    'rgba(59, 130, 246, 0.8)',  // Blue for males
                    'rgba(236, 72, 153, 0.8)',  // Pink for females
                ],
                borderColor: [
                    'rgba(59, 130, 246, 1)',
                    'rgba(236, 72, 153, 1)',
                ],
                borderWidth: 2
            }]
        };

        // Add undetermined if present
        if (undeterminedCount > 0) {
            chartData.labels.push('Indeterminado');
            chartData.datasets[0].data.push(undeterminedCount);
            chartData.datasets[0].backgroundColor.push('rgba(156, 163, 175, 0.8)');
            chartData.datasets[0].borderColor.push('rgba(156, 163, 175, 1)');
        }

        new Chart(ctx, {
            type: 'pie',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 14
                            },
                            padding: 15
                        }
                    },
                    title: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Monthly Reporting Chart (Lost vs Found + Seen)
        const monthlyReportingCtx = document.getElementById('monthlyReportingChart');
        const months = @json($data['monthly']['months']);
        const lostData = @json($data['monthly']['lost']);
        const foundData = @json($data['monthly']['found']);
        const seenData = @json($data['monthly']['seen']);

        new Chart(monthlyReportingCtx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [
                    {
                        label: 'Perdidas',
                        data: lostData,
                        borderColor: 'rgba(239, 68, 68, 1)',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointBackgroundColor: 'rgba(239, 68, 68, 1)',
                    },
                    {
                        label: 'Encontradas',
                        data: foundData,
                        borderColor: 'rgba(16, 185, 129, 1)',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointBackgroundColor: 'rgba(16, 185, 129, 1)',
                    },
                    {
                        label: 'Avistadas',
                        data: seenData,
                        borderColor: 'rgba(59, 130, 246, 1)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointBackgroundColor: 'rgba(59, 130, 246, 1)',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 14,
                                weight: 'bold'
                            },
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                return `${context.dataset.label}: ${context.parsed.y} reportes`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 12
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 12
                            }
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Monthly Reunited Pets Chart (Dogs and Cats)
        const monthlyReunitedCtx = document.getElementById('monthlyReunitedChart');
        const reunitedDogsData = @json($data['monthly']['reunited_dogs']);
        const reunitedCatsData = @json($data['monthly']['reunited_cats']);

        new Chart(monthlyReunitedCtx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [
                    {
                        label: 'Perros 🐶',
                        data: reunitedDogsData,
                        backgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 2,
                        borderRadius: 6,
                    },
                    {
                        label: 'Gatos 🐱',
                        data: reunitedCatsData,
                        backgroundColor: 'rgba(139, 92, 246, 0.8)',
                        borderColor: 'rgba(139, 92, 246, 1)',
                        borderWidth: 2,
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                size: 14,
                                weight: 'bold'
                            },
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        titleFont: {
                            size: 14
                        },
                        bodyFont: {
                            size: 13
                        },
                        callbacks: {
                            label: function(context) {
                                return `${context.dataset.label}: ${context.parsed.y} reencuentros`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: 12
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: 12
                            }
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Charts keep their screen size when printing unless resized to the print layout
        const resizeCharts = () => Object.values(Chart.instances).forEach((chart) => chart.resize());
        window.addEventListener('beforeprint', resizeCharts);
        window.addEventListener('afterprint', resizeCharts);
    </script>
</body>
</html>
