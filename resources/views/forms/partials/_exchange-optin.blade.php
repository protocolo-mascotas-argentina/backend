<x-select id="exchange_optin" label="¿Compartimos el caso con otras plataformas de búsqueda?" name="exchange_optin">
    <option value="Y" {{ old('exchange_optin', 'Y') === 'Y' ? 'selected' : '' }}>Sí, que lo vean en más lugares</option>
    <option value="N" {{ old('exchange_optin', 'Y') === 'N' ? 'selected' : '' }}>No, solo en Misión Mascota</option>
</x-select>

<p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
    Compartimos la mascota, la zona aproximada y las fotos del animal con plataformas que cumplen el estándar <a href="{{ route('developers.exchange') }}" class="underline" target="_blank">MEIDAM-AR</a>. Nunca tus datos de contacto: quien la reconozca llega a vos a través de esta publicación. Podés cambiarlo cuando quieras desde la publicación.
</p>
