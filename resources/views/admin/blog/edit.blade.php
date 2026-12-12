@extends('layouts.admin')

@section('content')
<main class="max-w-4xl mx-auto sm:px-6 lg:px-8 px-4 py-8" x-data="blogPostForm('{{ old('published_at', $blogPost->published_at ? $blogPost->published_at->format('Y-m-d\TH:i') : '') }}')">

    <div class="mb-6">
        <a href="{{ route('admin.blog.index') }}" class="inline-flex items-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver al Blog
        </a>
        <h1 class="mt-4 text-3xl font-bold text-gray-900 dark:text-white">Editar Artículo</h1>
    </div>

    @if (session('success'))
        <div class="mb-4 px-4 py-3 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('success') }}
        </div>
    @endif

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
        <form action="{{ route('admin.blog.update', $blogPost) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="px-4 py-5 sm:p-6 space-y-6">
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Título <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="title"
                        id="title"
                        value="{{ old('title', $blogPost->title) }}"
                        required
                        class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        placeholder="Título del artículo"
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
                        value="{{ old('slug', $blogPost->slug) }}"
                        class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        placeholder="titulo-del-articulo"
                    >
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Si se deja vacío, se generará automáticamente a partir del título.
                    </p>
                </div>

                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Contenido <span class="text-red-500">*</span>
                    </label>
                    <textarea
                        name="content"
                        id="content"
                        rows="12"
                        required
                        class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white font-mono"
                        placeholder="Contenido del artículo..."
                    >{{ old('content', $blogPost->content) }}</textarea>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Escribe el contenido de tu artículo.
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Imagen destacada actual
                    </label>
                    @if($blogPost->getFeaturedImageUrl())
                        <img src="{{ $blogPost->getFeaturedImageUrl() }}"
                             alt="{{ $blogPost->title }}"
                             class="w-full max-w-md rounded-lg mb-2">
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Sin imagen destacada</p>
                    @endif

                    <label for="featured_image" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mt-4">
                        Cambiar imagen destacada
                    </label>
                    <input
                        type="file"
                        name="featured_image"
                        id="featured_image"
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
                        <strong>Dimensiones recomendadas:</strong> 1200x630 píxeles (máx. 5MB)
                    </p>
                    <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">
                        La imagen se optimizará automáticamente para web y redes sociales
                    </p>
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
                                value="{{ old('meta_title', $blogPost->getAttributeValue('meta_title')) }}"
                                maxlength="255"
                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                            >
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Si se deja vacío, se usará el título del artículo.
                            </p>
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
                            >{{ old('meta_description', $blogPost->getAttributeValue('meta_description')) }}</textarea>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Descripción breve para motores de búsqueda (máx. 500 caracteres).
                            </p>
                        </div>
                    </div>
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
                            value="{{ old('published_at', $blogPost->published_at ? $blogPost->published_at->format('Y-m-d\TH:i') : '') }}"
                            class="block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white"
                        >
                        <button
                            type="button"
                            @click="setPublishNow"
                            class="dui-btn dui-btn-success dui-btn-sm whitespace-nowrap">
                            Ahora
                        </button>
                        <button
                            type="button"
                            @click="setPublishTomorrow"
                            class="dui-btn dui-btn-info dui-btn-sm whitespace-nowrap">
                            Mañana
                        </button>
                    </div>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Si se deja vacío, el artículo se guardará como borrador.
                    </p>
                </div>

                <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        <p>Creado: {{ $blogPost->created_at->format('d/m/Y H:i') }}</p>
                        <p>Última actualización: {{ $blogPost->updated_at->format('d/m/Y H:i') }}</p>
                        <p>Autor: {{ $blogPost->author->name }}</p>
                    </div>
                </div>
            </div>

            <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900 text-right sm:px-6 flex justify-between">
                <a href="{{ route('admin.blog.index') }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                    Cancelar
                </a>
                <div class="flex gap-2">
                    <a href="{{ route('blog.show', $blogPost->slug) }}" target="_blank" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                        Ver artículo
                    </a>
                    <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">
                        Actualizar Artículo
                    </button>
                </div>
            </div>
        </form>
    </div>

</main>

@push('scripts')
<script @cspNonce>
function blogPostForm(initialDate = '') {
    return {
        publishedAt: initialDate,
        setPublishNow() {
            const now = new Date();
            this.publishedAt = this.formatDateTime(now);
        },
        setPublishTomorrow() {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            tomorrow.setHours(9, 0, 0, 0); // Set to 9 AM tomorrow
            this.publishedAt = this.formatDateTime(tomorrow);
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
