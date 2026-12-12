<x-select id="instagram_mention" label="¿Podemos mencionar tu Instagram si difundimos el caso en el nuestro?" name="instagram_mention">
    <option value="N" {{ old('instagram_mention', 'N') === 'N' ? 'selected' : '' }}>No, gracias</option>
    <option value="Y" {{ old('instagram_mention', 'N') === 'Y' ? 'selected' : '' }}>Sí, que puedan escribirme</option>
</x-select>

<p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
    Sólo si cargaste tu usuario de Instagram arriba. Podés cambiarlo cuando quieras desde la publicación.
</p>
