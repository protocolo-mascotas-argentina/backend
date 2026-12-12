<div class="mb-4">
    <label for="tags" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Etiquetas</label>
    <select
        id="tags"
        multiple
        class="w-full bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 border border-gray-300 dark:border-gray-600 rounded-md"
    >
        @foreach($tags as $tag)
            <option value="{{ $tag->id }}">{{ $tag->name }}</option>
        @endforeach
    </select>
    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Puedes seleccionar hasta 5 etiquetas</p>
</div>
