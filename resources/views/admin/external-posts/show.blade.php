@extends('layouts.dashboard')

@section('title', 'Importación de Instagram #'.$post->id.' - Misión Mascota')

@section('heading', '@'.($post->handle ?? 'desconocido').' · '.$post->external_id)
@section('subheading', $post->status->label().' · importado '.($post->imported_at?->diffForHumans() ?? 'sin fecha'))

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.external-posts.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver al listado
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.external-post-status-badge :status="$post->status" />

            @if ($post->original_url)
                <a href="{{ $post->original_url }}" target="_blank" rel="noopener nofollow" class="dui-btn dui-btn-secondary dui-btn-sm">
                    Ver en Instagram
                </a>
            @endif

            @can('manage posts')
                @if ($post->pet)
                    <form method="POST" action="{{ route('admin.external-posts.refine', $post) }}">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">Refinar con Huellar</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.external-posts.retry', $post) }}">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Reintentar procesamiento</button>
                </form>
            @endcan
        </div>
    </div>

    @if ($post->error)
        <div class="dui-alert dui-alert-error">
            <span><span class="font-semibold">Error:</span> {{ $post->error }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <x-dashboard.panel title="Registro">
            <dl class="flex flex-col gap-2 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/50">ID interno</dt>
                    <dd>#{{ $post->id }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/50">Tipo detectado</dt>
                    <dd>{{ $post->detected_type ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/50">Event ID</dt>
                    <dd class="font-mono text-xs">{{ $post->event_id ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/50">Apify run</dt>
                    <dd class="font-mono text-xs">{{ $post->apify_run_id ?? '—' }}</dd>
                </div>
            </dl>
        </x-dashboard.panel>

        <x-dashboard.panel title="Posteo generado">
            @if ($post->pet)
                <dl class="flex flex-col gap-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-base-content/50">Mascota</dt>
                        <dd>
                            <a href="{{ route('pet.profile', $post->pet->id) }}" class="text-primary hover:underline">
                                {{ $post->pet->name ?: 'Sin nombre' }} — MMN{{ $post->pet->id }}
                            </a>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-base-content/50">Posteo</dt>
                        <dd>{{ class_basename($post->postable_type) }} #{{ $post->postable_id }}</dd>
                    </div>
                </dl>
            @else
                <p class="text-sm text-base-content/40">Todavía no se generó un posteo interno.</p>
            @endif
        </x-dashboard.panel>
    </div>

    @if ($images !== [])
        <x-dashboard.panel title="Imágenes originales">
            <div class="flex flex-wrap gap-3">
                @foreach ($images as $image)
                    <img src="{{ $image }}" alt="Foto original" loading="lazy"
                         class="h-32 w-32 rounded-lg border border-base-300 object-cover">
                @endforeach
            </div>
        </x-dashboard.panel>
    @endif

    @if ($classificationJson)
        <x-dashboard.panel title="Clasificación (IA)">
            <pre class="overflow-x-auto rounded-lg border border-base-300 bg-base-200 p-3 text-xs">{{ $classificationJson }}</pre>
        </x-dashboard.panel>
    @endif

    <x-dashboard.panel title="Payload crudo (Apify)">
        <details>
            <summary class="cursor-pointer text-sm text-base-content/60 hover:text-base-content">Ver payload</summary>
            <pre class="mt-3 overflow-x-auto rounded-lg border border-base-300 bg-base-200 p-3 text-xs">{{ $rawJson ?? '—' }}</pre>
        </details>
    </x-dashboard.panel>
@endsection
