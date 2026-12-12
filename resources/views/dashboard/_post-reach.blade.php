{{-- How many phones hold the case (mm-mobile docs/stats.md, "Reach shown to the family"): an estimate, family only. --}}
@if($reach)
    <div class="flex flex-wrap items-center gap-2 border-t border-base-300 px-4 py-3 text-sm text-base-content/70 sm:px-5">
        <span aria-hidden="true">📱</span>
        <span>
            Guardado en unos <b>{{ $reach['now'] }}</b> teléfonos de la app
            @if($reach['prev'] !== null && $reach['now'] > $reach['prev'])
                <span class="text-success">(+{{ $reach['now'] - $reach['prev'] }} desde la semana anterior)</span>
            @endif
            · Cuantos más lo pasen de mano en mano, más lejos llega.
        </span>
    </div>
@endif
