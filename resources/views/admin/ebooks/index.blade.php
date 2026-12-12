@extends('layouts.admin')

@section('content')
<main class="max-w-7xl mx-auto sm:px-6 lg:px-8 px-4 py-8">

    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Ebooks</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Gestiona los ebooks de la plataforma</p>
        </div>
        <a href="{{ route('admin.ebooks.create') }}" class="dui-btn dui-btn-secondary dui-btn-sm">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Nuevo Ebook
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 px-4 py-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if($ebooks->isEmpty())
        <div class="text-center py-12 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">No hay ebooks</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Comienza creando un nuevo ebook.</p>
            <div class="mt-6">
                <a href="{{ route('admin.ebooks.create') }}" class="dui-btn dui-btn-secondary dui-btn-sm">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Nuevo Ebook
                </a>
            </div>
        </div>
    @else
        <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-md">
            <ul role="list" class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($ebooks as $ebook)
                    <li>
                        <div class="px-4 py-4 sm:px-6 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-4 flex-1 min-w-0">
                                @if($ebook->getCoverImageThumbUrl())
                                    <img src="{{ $ebook->getCoverImageThumbUrl() }}"
                                         alt="{{ $ebook->title }}"
                                         class="w-16 h-24 rounded object-cover">
                                @else
                                    <div class="w-16 h-24 bg-gray-200 dark:bg-gray-700 rounded flex items-center justify-center">
                                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                        </svg>
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                        {{ $ebook->title }}
                                    </h3>
                                    <div class="mt-1 flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-{{ $ebook->status->color() }}-100 text-{{ $ebook->status->color() }}-800 dark:bg-{{ $ebook->status->color() }}-900 dark:text-{{ $ebook->status->color() }}-200">
                                            {{ $ebook->status->label() }}
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $ebook->estimated_reading_minutes }} min de lectura
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ count($ebook->chapters ?? []) }} capítulos
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $ebook->user_progress_count }} lectores
                                        </span>
                                    </div>
                                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        {{ $ebook->author->name }} &bull; {{ $ebook->created_at->format('d/m/Y') }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($ebook->isPublished())
                                    <a href="{{ route('ebooks.show', $ebook->slug) }}" target="_blank" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        Ver
                                    </a>
                                @endif
                                <a href="{{ route('admin.ebooks.edit', $ebook) }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    Editar
                                </a>
                                <form action="{{ route('admin.ebooks.destroy', $ebook) }}" method="POST" class="inline-block" data-confirm="¿Estás seguro de que deseas eliminar este ebook?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-4">
            {{ $ebooks->links() }}
        </div>
    @endif

</main>
@endsection
