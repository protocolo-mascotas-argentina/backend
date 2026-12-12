<nav aria-label="Secciones de la lista" class="sticky top-0 z-10 -mx-1 flex flex-wrap gap-1 rounded-box border border-base-300 bg-base-100/95 p-1 backdrop-blur">
    <a href="#pares" class="dui-btn dui-btn-ghost dui-btn-sm">Pares <span class="dui-badge dui-badge-sm">{{ count($cards) }}</span></a>
    @if ($reviewList->isAlive())
        <a href="#agregar" class="dui-btn dui-btn-ghost dui-btn-sm">Agregar <span class="dui-badge dui-badge-sm">{{ $suggestions->count() }}</span></a>
        <a href="#familias" class="dui-btn dui-btn-ghost dui-btn-sm">Familias <span class="dui-badge dui-badge-sm">{{ $audience->count() }}</span></a>
    @endif
    <a href="#datos" class="dui-btn dui-btn-ghost dui-btn-sm">Datos</a>
</nav>
