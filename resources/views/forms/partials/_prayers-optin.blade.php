<x-select id="prayers_optin" label="¿Deseás que incluyamos tu caso en la lista de oraciones?" name="prayers_optin">
    <option value="0" {{ old('prayers_optin', $pet->prayers_optin ?? false) == false ? 'selected' : '' }}>No, prefiero que no</option>
    <option value="1" {{ old('prayers_optin', $pet->prayers_optin ?? false) == true ? 'selected' : '' }}>Sí, por favor 🕊️</option>
</x-select>

<p class="text-sm text-gray-500 mt-1">
    Al optar por incluir tu caso en la lista de oraciones, tu mascota será mencionada en una cadena solidaria de apoyo y buenos deseos que mantenemos entre familias y voluntarios de Misión Mascota. Esta participación es completamente opcional y gratuita.
</p>
