<style @cspNonce>
    .report-nav {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 16px 20px;
        margin: -20px -20px 20px -20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border-radius: 0;
    }
    .report-nav-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }
    .report-nav-title {
        margin: 0;
        color: white;
        font-size: 18px;
    }
    .report-nav-subtitle {
        margin: 4px 0 0;
        color: rgba(255,255,255,0.9);
        font-size: 13px;
    }
    .report-nav-btn {
        background: rgba(255,255,255,0.2);
        color: white;
        padding: 8px 16px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        border: 1px solid rgba(255,255,255,0.3);
        transition: all 0.2s;
        white-space: nowrap;
    }
    .report-nav-btn:hover {
        background: rgba(255,255,255,0.3);
    }
    .report-nav-quick {
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid rgba(255,255,255,0.2);
    }
    .report-nav-quick-label {
        margin: 0 0 8px;
        color: rgba(255,255,255,0.9);
        font-size: 13px;
        font-weight: 600;
    }
    .report-nav-links {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .report-nav-week {
        background: rgba(255,255,255,0.15);
        color: white;
        padding: 6px 12px;
        border-radius: 4px;
        text-decoration: none;
        font-size: 13px;
        border: 1px solid rgba(255,255,255,0.2);
        transition: all 0.2s;
    }
    .report-nav-week:hover {
        background: rgba(255,255,255,0.25);
    }
    .report-nav-week-current {
        background: white;
        color: #667eea;
        padding: 6px 12px;
        border-radius: 4px;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    @media (max-width: 768px) {
        .report-nav {
            padding: 12px 16px;
            margin: -20px -20px 16px -20px;
        }
        .report-nav-title {
            font-size: 16px;
        }
        .report-nav-subtitle {
            font-size: 12px;
        }
        .report-nav-btn {
            padding: 6px 12px;
            font-size: 13px;
        }
        .report-nav-quick {
            margin-top: 12px;
            padding-top: 12px;
        }
        .report-nav-quick-label {
            font-size: 12px;
        }
        .report-nav-week, .report-nav-week-current {
            font-size: 12px;
            padding: 5px 10px;
        }
    }

    @media (max-width: 480px) {
        .report-nav {
            padding: 10px 12px;
        }
        .report-nav-header {
            gap: 12px;
        }
        .report-nav-title {
            font-size: 14px;
        }
        .report-nav-subtitle {
            display: none;
        }
        .report-nav-btn {
            padding: 6px 10px;
            font-size: 12px;
        }
        .report-nav-links {
            gap: 4px;
        }
        .report-nav-week, .report-nav-week-current {
            font-size: 11px;
            padding: 4px 8px;
        }
    }
</style>

<nav class="report-nav">
    <div class="report-nav-header">
        <div>
            <h3 class="report-nav-title">📊 Partes Semanales - Misión Mascota</h3>
            <p class="report-nav-subtitle">Reportes de búsquedas activas</p>
        </div>

        <div>
            <a href="{{ route('public.reports.index') }}" class="report-nav-btn">
                📋 Ver todos
            </a>
        </div>
    </div>

    @if($reports->count() > 1)
    <div class="report-nav-quick">
        <p class="report-nav-quick-label">Navegación rápida:</p>
        <div class="report-nav-links">
            @foreach($reports as $report)
                @if($report['is_current'])
                    <span class="report-nav-week-current">
                        Semana {{ $report['week'] }}
                    </span>
                @else
                    <a href="{{ $report['url'] }}" class="report-nav-week">
                        Semana {{ $report['week'] }}
                    </a>
                @endif
            @endforeach
        </div>
    </div>
    @endif
</nav>
