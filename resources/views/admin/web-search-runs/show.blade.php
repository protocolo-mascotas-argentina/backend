@extends('layouts.dashboard')

@section('title', 'Detalle de búsqueda web - Misión Mascota')

@section('heading', 'Detalle de la ejecución')
@section('subheading', $run->intent?->label().' · '.($run->source === 'manual' ? 'Manual' : 'Programada').' · '.$run->started_at?->format('Y-m-d H:i'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.web-search-runs.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a las ejecuciones
        </a>
        <x-ui.web-search-run-status-badge :status="$run->status" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 p-4 shadow-sm sm:p-5">
        <h2 class="text-xl font-bold">
            @if ($run->pet)
                <a href="{{ route('pet.profile', $run->pet->id) }}" class="text-primary hover:underline">
                    {{ $run->pet->name ?: 'Sin nombre' }} — MMN{{ $run->pet->id }}
                </a>
            @else
                {{ class_basename($run->post_type) }} #{{ $run->post_id }}
            @endif
        </h2>
    </div>

    @if ($run->status === \App\Enums\WebSearchRunStatus::Failed && $run->error)
        <div class="dui-alert dui-alert-error">
            <span>{{ $run->error }}</span>
        </div>
    @endif

    <x-dashboard.panel title="Qué encontró la búsqueda" subtitle="Resultados agrupados por plataforma y cuenta">
        @if (count($summary))
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($summary as $group)
                    <div class="rounded-lg border border-base-300 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold">{{ $group['label'] }}</p>
                            <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $group['count'] }} resultados</span>
                        </div>

                        @if (count($group['accounts']))
                            <ul class="mt-3 flex flex-col gap-1.5">
                                @foreach ($group['accounts'] as $account)
                                    <li class="flex items-center justify-between gap-2 text-sm">
                                        <a href="{{ $account['url'] }}" target="_blank" rel="noopener noreferrer"
                                           class="truncate text-primary hover:underline">{{ $account['account'] }}</a>
                                        <span class="shrink-0 text-xs text-base-content/40">×{{ $account['count'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-3 text-sm text-base-content/40">Sin cuentas identificables.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <x-dashboard.empty icon="search" title="Sin resultados"
                               description="No se registraron resultados para esta ejecución." />
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel :title="'Fotos relacionadas ('.$run->images->count().')'"
                       subtitle="Miniaturas servidas por el proxy del sitio; la imagen original nunca se copia">
        @if ($run->images->count())
            <div x-data="webSearchGallery" class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                @foreach ($run->images as $image)
                    <figure class="group relative overflow-hidden rounded-lg border border-base-300 bg-base-200">
                        <img src="{{ route('admin.web-search-image.proxy', $image) }}"
                             alt="{{ $image->description ?? 'Resultado' }}"
                             loading="lazy"
                             class="aspect-square w-full cursor-zoom-in object-cover transition group-hover:opacity-90"
                             @click="zoom($el.src, @js($image->description))"
                             x-on:error="$el.closest('figure').classList.add('opacity-40')">
                        @if ($image->description)
                            <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 truncate bg-black/60 px-2 py-1 text-[10px] text-white opacity-0 transition group-hover:opacity-100">
                                {{ $image->description }}
                            </figcaption>
                        @endif
                    </figure>
                @endforeach

                <div x-show="open" x-cloak
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
                     @click="close()" @keydown.escape.window="close()">
                    <figure class="max-h-full max-w-3xl" @click.stop>
                        <img :src="current" class="max-h-[80vh] w-auto rounded-lg object-contain" alt="">
                        <figcaption x-show="caption" x-text="caption" class="mt-2 text-center text-sm text-white/80"></figcaption>
                    </figure>
                    <button type="button" @click="close()" class="dui-btn dui-btn-circle dui-btn-sm absolute right-4 top-4" aria-label="Cerrar">✕</button>
                </div>
            </div>
        @else
            <x-dashboard.empty icon="eye" title="Sin fotos"
                               description="No se recolectaron fotos en esta ejecución." />
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel :title="'Resultados en crudo ('.$run->hits->count().')'" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Resultado</th>
                        <th class="hidden sm:table-cell">Plataforma</th>
                        <th class="hidden md:table-cell">Cuenta</th>
                        <th class="hidden lg:table-cell">Consulta</th>
                        <th>Score</th>
                        <th class="text-right"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($run->hits as $hit)
                        <tr class="hover align-top">
                            <td class="max-w-md">
                                <a href="{{ $hit->url }}" target="_blank" rel="noopener noreferrer"
                                   class="font-medium text-primary hover:underline">{{ $hit->title ?: $hit->url }}</a>
                                <p class="truncate text-xs text-base-content/40">{{ $hit->domain }}</p>
                            </td>
                            <td class="hidden text-xs sm:table-cell">{{ $hit->platformLabel() }}</td>
                            <td class="hidden text-xs md:table-cell">{{ $hit->account ?: '—' }}</td>
                            <td class="hidden text-xs text-base-content/50 lg:table-cell">{{ $hit->query }}</td>
                            <td class="font-mono text-xs">{{ number_format($hit->score, 2) }}</td>
                            <td class="text-right">
                                @if ($hit->promoted)
                                    <a href="{{ route('admin.web-sightings.index') }}" class="dui-btn dui-btn-success dui-btn-xs">candidato</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-dashboard.empty icon="search" title="Sin resultados"
                                                   description="Esta ejecución no registró resultados." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>
@endsection

@push('scripts')
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            Alpine.data('webSearchGallery', () => ({
                open: false,
                current: '',
                caption: '',

                zoom(url, caption) {
                    this.current = url;
                    this.caption = caption || '';
                    this.open = true;
                },

                close() {
                    this.open = false;
                },
            }));
        });
    </script>
@endpush
