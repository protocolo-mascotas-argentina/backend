<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>

    <div role="tablist" class="dui-tabs dui-tabs-boxed">
        <a role="tab" href="{{ route('admin.calcos.requests.index') }}" class="dui-tab {{ request()->routeIs('admin.calcos.requests.*') ? 'dui-tab-active' : '' }}">Solicitudes</a>
        <a role="tab" href="{{ route('admin.calcos.packages.index') }}" class="dui-tab {{ request()->routeIs('admin.calcos.packages.*') ? 'dui-tab-active' : '' }}">Paquetes</a>
        <a role="tab" href="{{ route('admin.calcos.difusion.index') }}" class="dui-tab {{ request()->routeIs('admin.calcos.difusion.*') ? 'dui-tab-active' : '' }}">Difusión</a>
        <a role="tab" href="{{ route('admin.calcos.models.index') }}" class="dui-tab {{ request()->routeIs('admin.calcos.models.*') ? 'dui-tab-active' : '' }}">Modelos</a>
        <a role="tab" href="{{ route('admin.calcos.summary') }}" class="dui-tab {{ request()->routeIs('admin.calcos.summary*') ? 'dui-tab-active' : '' }}">Resumen</a>
    </div>

    <a href="{{ route('store.calcos.print') }}" target="_blank" class="dui-btn dui-btn-ghost dui-btn-sm ml-auto">Ver página pública ↗</a>
</div>
