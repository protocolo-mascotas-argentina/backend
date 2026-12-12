{{-- Opt-in: unticked by default. Being in only lets the team reach out; the contact goes to nobody else. --}}
<label for="search_walks_optin" class="mt-6 flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-900 dark:bg-emerald-950/30">
    <span class="min-w-0">
        <span class="block font-semibold text-gray-900 dark:text-gray-100">🚶 Sumame a las caminatas solidarias de mi zona</span>
        <span class="mt-1 block text-sm text-gray-600 dark:text-gray-300">
            Salimos a buscar en grupo, con otras familias que también buscan cerca, a varias mascotas en un mismo recorrido.
            El equipo de Misión Mascota puede contactarte para coordinarlas. Tus datos de contacto no se comparten con otras familias sin tu confirmación.
            <a href="{{ route('search-walks.index') }}" target="_blank" class="underline">¿Qué son las caminatas?</a>
        </span>
    </span>
    <input type="checkbox" id="search_walks_optin" name="search_walks_optin" value="1" class="dui-toggle dui-toggle-success mt-1 shrink-0" @checked(old('search_walks_optin'))>
</label>
