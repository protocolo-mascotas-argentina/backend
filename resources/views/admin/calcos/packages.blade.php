@extends('layouts.dashboard')

@section('title', 'Paquetes de calcos - Misión Mascota')

@section('heading', 'Archivos de calcos')
@section('subheading', 'Paquetes entregados y sus descargas')

@section('content')
    @include('admin._flash')
    @include('admin.calcos._tabs')

    <form method="GET" action="{{ route('admin.calcos.packages.index') }}" class="flex flex-wrap items-center gap-2">
        <div class="dui-join">
            @foreach($filters as $key => $label)
                <a href="{{ route('admin.calcos.packages.index', ['estado' => $key, 'q' => $search ?: null]) }}"
                   class="dui-btn dui-btn-sm dui-join-item {{ $filter === $key ? 'dui-btn-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        <input type="hidden" name="estado" value="{{ $filter }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Código, email o nombre" class="dui-input dui-input-bordered dui-input-sm w-64">
        <button type="submit" class="dui-btn dui-btn-sm">Buscar</button>
    </form>

    <div class="flex flex-col gap-3">
        @forelse($packages as $package)
            <article class="rounded-xl border border-base-300 bg-base-100 p-4">
                <header class="flex flex-wrap items-center gap-3">
                    <a href="{{ $package->verifyUrl() }}" target="_blank" class="font-mono font-semibold hover:underline">{{ $package->code() }}</a>
                    @if($package->isRevoked())
                        <span class="dui-badge dui-badge-error">Revocado</span>
                    @elseif($package->isDownloadable())
                        <span class="dui-badge dui-badge-success">Descargable hasta {{ $package->expires_at->format('d/m/Y') }}</span>
                    @else
                        <span class="dui-badge dui-badge-ghost">Vencido</span>
                    @endif
                    @if($package->print_outcome)
                        <span class="dui-badge dui-badge-info">{{ $package->print_outcome->label() }}@if($package->printed_quantity) · {{ $package->printed_quantity }}@endif</span>
                    @endif
                    <span class="ml-auto text-sm text-base-content/60">{{ $package->hits_count }} {{ $package->hits_count === 1 ? 'descarga' : 'descargas' }}</span>
                </header>

                <p class="mt-2 text-sm">
                    {{ $package->user?->name ?? 'Cuenta eliminada' }}
                    @if($package->user) <span class="text-base-content/60">· {{ $package->user->email }}</span> @endif
                    <span class="text-base-content/60">· {{ $package->holder_label }}</span>
                </p>
                <p class="text-sm text-base-content/60">{{ $package->contentsSummary() }} · generado el {{ $package->created_at->format('d/m/Y H:i') }} · términos {{ $package->terms_version }} desde {{ $package->terms_ip ?? '—' }}</p>
                @if($package->sha256)
                    <p class="break-all font-mono text-[11px] text-base-content/60">ZIP {{ $package->sha256 }}</p>
                @endif
                @if($package->isRevoked())
                    <p class="mt-1 text-sm">Revocado el {{ $package->revoked_at->format('d/m/Y') }} por {{ $package->revoker?->name ?? '—' }}: {{ $package->revoke_reason }}</p>
                @endif
                @if($package->placed_at)
                    <p class="mt-1 text-sm"><span class="text-base-content/60">Dónde las pegó:</span> {{ $package->placed_at }}</p>
                @endif

                @if($package->hits->isNotEmpty())
                    <details class="mt-2 text-sm">
                        <summary class="cursor-pointer text-base-content/60">Últimas descargas</summary>
                        <ul class="mt-2 flex flex-col gap-1 font-mono text-xs">
                            @foreach($package->hits as $hit)
                                <li>{{ $hit->created_at->format('d/m/Y H:i') }} · {{ $hit->ip ?? '—' }} · {{ \Illuminate\Support\Str::limit((string) $hit->user_agent, 80) }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif

                @unless($package->isRevoked())
                    <details class="mt-2 text-sm">
                        <summary class="cursor-pointer text-base-content/60">Revocar</summary>
                        <form method="POST" action="{{ route('admin.calcos.packages.revoke', $package) }}" class="mt-2 flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="reason" required minlength="5" maxlength="1000" placeholder="Motivo" class="dui-input dui-input-bordered dui-input-xs flex-1">
                            <label class="flex items-center gap-1 text-xs">
                                <input type="checkbox" name="block" value="1" class="dui-checkbox dui-checkbox-xs"> bloquear la cuenta para calcos
                            </label>
                            <button type="submit" class="dui-btn dui-btn-error dui-btn-xs">Revocar</button>
                        </form>
                        <p class="mt-1 text-xs text-base-content/60">El archivo se borra ya y el código pasa a figurar como revocado.</p>
                    </details>
                @endunless
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-base-300 p-8 text-center text-base-content/60">No hay paquetes con este filtro.</p>
        @endforelse
    </div>

    {{ $packages->links() }}
@endsection
