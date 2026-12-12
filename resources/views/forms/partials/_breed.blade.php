<div class="grid grid-cols-1 md:grid-cols-1 gap-4">
    <div>
        <x-select id="pet_breed_id" label="Raza" name="pet_breed_id">
            @foreach($breeds as $id => $name)
                <option value="{{ $id }}" {{ old('pet_breed_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
            @endforeach
            <option value="" {{ old('pet_breed_id') == '' ? 'selected' : '' }}>(Otra)</option>
        </x-select>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-1 gap-4" id="breed_other">
    <x-input id="pet_breed" label="Raza (otra)" name="pet_breed" placeholder="Raza" />
</div>

<div class="grid grid-cols-1 md:grid-cols-1 gap-4" id="breed_other">
    <x-select id="pet_is_pure_bred" label="Es cruza?" name="pet_is_pure_bred">
        <option value="N" {{ old('pet_is_pure_bred') == 'N' ? 'selected' : '' }}>Es cruza</option>
        <option value="Y" {{ old('pet_is_pure_bred') == 'Y' ? 'selected' : '' }}>Es puro (pedigree)</option>
    </x-select>
</div>

{{-- Breed protection alert - shown when a specific breed is selected --}}
<div id="breed-protection-alert"
     class="hidden mt-3 p-3 bg-amber-50 dark:bg-amber-900/30 border border-amber-300 dark:border-amber-600 rounded-lg transition-all duration-200">
    <div class="flex items-start gap-2">
        <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
            <path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 0 0-5.25 5.25v3a3 3 0 0 0-3 3v6.75a3 3 0 0 0 3 3h10.5a3 3 0 0 0 3-3v-6.75a3 3 0 0 0-3-3v-3c0-2.9-2.35-5.25-5.25-5.25Zm3.75 8.25v-3a3.75 3.75 0 1 0-7.5 0v3h7.5Z" clip-rule="evenodd" />
        </svg>
        <div class="flex-1">
            <p class="text-sm font-semibold text-amber-800 dark:text-amber-200">
                Protegé a tu mascota
            </p>
            <p class="text-xs text-amber-700 dark:text-amber-300 mt-1">
                Te recomendamos completar los <strong>"Detalles Reservados"</strong> más abajo en el formulario. Esta información secreta ayuda a verificar la identidad del verdadero dueño y proteger a tu mascota de reclamos falsos.
            </p>
        </div>
    </div>
</div>

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    const breedSelect = document.getElementById('pet_breed_id');
    const otherBreedInput = document.getElementById('pet_breed');
    const otherBreedControl = document.getElementById('breed_other');
    const breedProtectionAlert = document.getElementById('breed-protection-alert');

    function getMestizoOptionValue() {
        const mestizoOption = Array.from(breedSelect.options).find(option =>
            option.text.toLowerCase().includes('mestizo')
        );
        return mestizoOption ? mestizoOption.value : null;
    }

    function setDefaultBreed() {
        const mestizoOption = Array.from(breedSelect.options).find(option =>
            option.text.toLowerCase().includes('mestizo')
        );
        if (mestizoOption && !breedSelect.value) {
            mestizoOption.selected = true;
        }
    }

    function toggleOtherBreedField() {
        const isOtherSelected = breedSelect.value === '';
        otherBreedControl.style.display = isOtherSelected ? 'block' : 'none';
        otherBreedInput.value = isOtherSelected ? '' : breedSelect.options[breedSelect.selectedIndex].text;
    }

    function toggleBreedProtectionAlert() {
        if (breedProtectionAlert) {
            const mestizoValue = getMestizoOptionValue();
            const isSpecificBreed = breedSelect.value !== '' && breedSelect.value !== mestizoValue;
            breedProtectionAlert.classList.toggle('hidden', !isSpecificBreed);
        }
    }

    setDefaultBreed();
    toggleOtherBreedField();
    toggleBreedProtectionAlert();

    breedSelect.addEventListener('change', function() {
        toggleOtherBreedField();
        toggleBreedProtectionAlert();
    });
})
</script>
@endpush
