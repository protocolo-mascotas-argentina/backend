@extends('layouts.dashboard')

@section('title', 'Upload huérfano · '.$eventId.' - Misión Mascota')

@section('heading', $eventId)
@section('subheading', $createdAt ? 'Event ID creado el '.$createdAt->format('Y-m-d').' ('.$createdAt->diffForHumans().')' : 'Sin fecha en el event ID')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.orphaned-uploads.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver al listado
        </a>
    </div>

    <div class="dui-alert dui-alert-warning">
        <span>
            Este directorio no tiene ningún <code class="rounded bg-base-200 px-1">FormSubmission</code> asociado.
            Son archivos que quedaron tras un formulario abandonado o fallido.
        </span>
    </div>

    <x-dashboard.panel :title="$files->count().' archivo(s)'">
        @if ($files->count() > 0)
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                @foreach ($files as $file)
                    <figure class="overflow-hidden rounded-lg border border-base-300">
                        @if ($file['is_image'])
                            <a href="{{ $file['url'] }}" target="_blank" rel="noopener">
                                <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}" loading="lazy"
                                     class="aspect-square w-full object-cover">
                            </a>
                        @else
                            <div class="flex aspect-square w-full items-center justify-center bg-base-200 p-2 text-center text-xs text-base-content/50">
                                {{ $file['name'] }}
                            </div>
                        @endif

                        <figcaption class="p-2 text-xs">
                            <p class="truncate font-mono" title="{{ $file['name'] }}">{{ $file['name'] }}</p>
                            <p class="text-base-content/50">{{ $file['size_human'] }}</p>
                            <p class="text-base-content/50">{{ $file['last_modified']->format('Y-m-d H:i') }}</p>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @else
            <x-dashboard.empty icon="grid" title="Directorio vacío" description="No quedó ningún archivo adentro." />
        @endif
    </x-dashboard.panel>

    <form method="POST" action="{{ route('admin.orphaned-uploads.destroy', $eventId) }}"
          data-confirm="¿Eliminar permanentemente este directorio y todos sus archivos?">
        @csrf
        @method('DELETE')
        <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar directorio completo</button>
    </form>
@endsection
