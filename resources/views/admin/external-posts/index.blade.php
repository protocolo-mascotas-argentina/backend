@extends('layouts.dashboard')

@section('title', 'Importaciones de Instagram - Misión Mascota')

@section('heading', 'Importaciones de Instagram')
@section('subheading', 'Posteos traídos por el scraper y su estado en la tubería de procesamiento')

@section('content')
    @include('admin._flash')

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.external-posts.index', array_filter(['per_page' => $perPage])) }}"
                   @class([
                       'dui-btn dui-btn-xs',
                       'dui-btn-primary' => $status === null,
                       'dui-btn-ghost' => $status !== null,
                   ])>
                    Todos <span class="opacity-70">({{ number_format($stats['all']) }})</span>
                </a>

                @foreach ($stages as $stage)
                    <a href="{{ route('admin.external-posts.index', array_filter(['status' => $stage->value, 'per_page' => $perPage])) }}"
                       @class([
                           'dui-btn dui-btn-xs',
                           'dui-btn-primary' => $status === $stage,
                           'dui-btn-ghost' => $status !== $stage,
                       ])>
                        {{ $stage->label() }} <span class="opacity-70">({{ number_format($stats[$stage->value]) }})</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.external-posts.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $status?->value }}">
                <select name="per_page" data-autosubmit
                        class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">{{ number_format($posts->total(), 0, ',', '.') }} importaciones</p>
            @if ($posts->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $posts->currentPage() }} de {{ $posts->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Cuenta</th>
                        <th>Estado</th>
                        <th class="hidden lg:table-cell">Tipo</th>
                        <th class="hidden sm:table-cell">Mascota</th>
                        <th class="hidden md:table-cell">Importado</th>
                        <th class="hidden xl:table-cell">Original</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posts as $post)
                        <tr class="hover">
                            <td>
                                <p class="font-medium">&#64;{{ $post->handle ?? '—' }}</p>
                                <code class="rounded bg-base-200 px-1.5 py-0.5 text-[0.65rem] text-base-content/60">{{ $post->external_id }}</code>
                            </td>

                            <td>
                                <x-ui.external-post-status-badge :status="$post->status" />
                                @if ($post->error)
                                    <p class="max-w-xs truncate text-xs text-error" title="{{ $post->error }}">{{ $post->error }}</p>
                                @endif
                            </td>

                            <td class="hidden text-xs lg:table-cell">{{ $post->detected_type ?? '—' }}</td>

                            <td class="hidden text-xs sm:table-cell">
                                @if ($post->pet)
                                    <a href="{{ route('pet.profile', $post->pet->id) }}" class="font-medium text-primary hover:underline">
                                        {{ $post->pet->name ?: 'Sin nombre' }} — MMN{{ $post->pet->id }}
                                    </a>
                                @else
                                    <span class="text-base-content/30">—</span>
                                @endif
                            </td>

                            <td class="hidden text-xs md:table-cell" title="{{ $post->imported_at?->format('Y-m-d H:i:s') }}">
                                {{ $post->imported_at?->diffForHumans() ?? '—' }}
                            </td>

                            <td class="hidden text-xs xl:table-cell">
                                @if ($post->original_url)
                                    <a href="{{ $post->original_url }}" target="_blank" rel="noopener nofollow"
                                       class="text-primary hover:underline">Instagram</a>
                                @else
                                    <span class="text-base-content/30">—</span>
                                @endif
                            </td>

                            <td>
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('admin.external-posts.show', $post) }}"
                                       class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                       data-tip="Ver detalle">
                                        <x-dashboard.icon name="eye" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-dashboard.empty
                                    icon="grid"
                                    title="Sin importaciones"
                                    description="No hay importaciones registradas con este filtro." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($posts->hasPages())
        <div>
            {{ $posts->links() }}
        </div>
    @endif
@endsection
