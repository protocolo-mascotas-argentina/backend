@extends('layouts.admin')

@section('content')
<main class="max-w-4xl mx-auto sm:px-6 lg:px-8 px-4 py-8" x-data="ebookForm()">

    <div class="mb-6">
        <a href="{{ route('admin.ebooks.index') }}" class="inline-flex items-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver a Ebooks
        </a>
        <h1 class="mt-4 text-3xl font-bold text-gray-900 dark:text-white">Nuevo Ebook</h1>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 bg-red-100 border border-red-400 text-red-700 rounded">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg">
        <form action="{{ route('admin.ebooks.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="px-4 py-5 sm:p-6 space-y-6">
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Título <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        value="{{ old('title') }}"
                        required
                        class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        placeholder="Título del ebook"
                    >
                </div>

                <div>
                    <label for="slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Slug (URL amigable)
                    </label>
                    <input
                        type="text"
                        name="slug"
                        id="slug"
                        value="{{ old('slug') }}"
                        class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        placeholder="titulo-del-ebook"
                    >
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Si se deja vacío, se generará automáticamente a partir del título.
                    </p>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Descripción
                    </label>
                    <textarea
                        name="description"
                        id="description"
                        rows="3"
                        class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        placeholder="Breve descripción del ebook..."
                    >{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Contenido (Markdown) <span class="text-red-500">*</span>
                    </label>
                    <textarea
                        name="content"
                        id="content"
                        rows="20"
                        required
                        x-model="content"
                        class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white font-mono"
                        placeholder="## Capítulo 1: Introducción

Escribe aquí el contenido del primer capítulo...

## Capítulo 2: Desarrollo

Continúa con el siguiente capítulo..."
                    >{{ old('content') }}</textarea>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Usa encabezados H2 (##) para definir los capítulos. Se detectarán automáticamente para la tabla de contenidos.
                    </p>
                </div>

                <div x-show="chapters.length > 0" class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4">
                    <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vista previa de capítulos:</h4>
                    <ol class="list-decimal list-inside space-y-1 text-sm text-gray-600 dark:text-gray-400">
                        <template x-for="chapter in chapters" :key="chapter">
                            <li x-text="chapter"></li>
                        </template>
                    </ol>
                </div>

                <div>
                    <label for="cover_image" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Imagen de portada
                    </label>
                    <input
                        type="file"
                        name="cover_image"
                        id="cover_image"
                        accept="image/*"
                        class="mt-1 block w-full text-sm text-gray-500 dark:text-gray-400
                               file:mr-4 file:py-2 file:px-4
                               file:rounded-md file:border-0
                               file:text-sm file:font-semibold
                               file:bg-indigo-50 file:text-indigo-700
                               hover:file:bg-indigo-100
                               dark:file:bg-gray-700 dark:file:text-gray-300"
                    >
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        <strong>Dimensiones recomendadas:</strong> 400x600 píxeles (máx. 5MB)
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Estado <span class="text-red-500">*</span>
                        </label>
                        <select
                            name="status"
                            id="status"
                            required
                            class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        >
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" {{ old('status') === $status->value ? 'selected' : '' }}>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="published_at" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Fecha de publicación
                        </label>
                        <div class="mt-1 flex gap-2">
                            <input
                                type="datetime-local"
                                name="published_at"
                                id="published_at"
                                x-model="publishedAt"
                                value="{{ old('published_at') }}"
                                class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            >
                            <button
                                type="button"
                                @click="setPublishNow"
                                class="dui-btn dui-btn-success dui-btn-sm whitespace-nowrap">
                                Ahora
                            </button>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">SEO</h3>

                    <div class="space-y-4">
                        <div>
                            <label for="meta_title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Meta Título
                            </label>
                            <input
                                type="text"
                                name="meta_title"
                                id="meta_title"
                                value="{{ old('meta_title') }}"
                                maxlength="255"
                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            >
                        </div>

                        <div>
                            <label for="meta_description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Meta Descripción
                            </label>
                            <textarea
                                name="meta_description"
                                id="meta_description"
                                rows="3"
                                maxlength="500"
                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            >{{ old('meta_description') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900 text-right sm:px-6 flex justify-between">
                <a href="{{ route('admin.ebooks.index') }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                    Cancelar
                </a>
                <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">
                    Crear Ebook
                </button>
            </div>
        </form>
    </div>

</main>

@push('scripts')
<script @cspNonce>
function ebookForm() {
    return {
        publishedAt: '',
        content: '',
        get chapters() {
            const matches = this.content.match(/^##\s+(.+)$/gm) || [];
            return matches.map(m => m.replace(/^##\s+/, ''));
        },
        setPublishNow() {
            const now = new Date();
            this.publishedAt = this.formatDateTime(now);
        },
        formatDateTime(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            return `${year}-${month}-${day}T${hours}:${minutes}`;
        }
    }
}
</script>
@endpush
@endsection
