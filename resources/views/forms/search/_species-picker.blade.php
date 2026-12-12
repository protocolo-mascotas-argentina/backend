<h1 class="text-center text-gray-600">Especie</h1>
<div class="grid grid-cols-3 gap-4 my-4">
    <!-- Female Option -->
    <input type="radio" id="species-dog" name="pet_species" value="{{ \App\Utils\Enums\Species::DOG->value }}"
           class="species-option hidden" {{ old('pet_species') == \App\Utils\Enums\Species::DOG->value ? 'checked' : '' }}>
    <label for="species-dog" class="bg-amber-100 flex flex-col items-center justify-center border-2 border-gray-300 px-4 py-6 rounded-lg cursor-pointer text-center">
        <img class="text-base mx-auto w-12 h-12 mb-2" src="{{ asset('/storage/site/icons/perro.png') }}" alt="Caninos" title="Caninos">
        <span class="block text-lg text-amber-600 font-bold">Perro</span>
    </label>

    <!-- Male Option -->
    <input type="radio" id="species-cat" name="pet_species" value="{{ \App\Utils\Enums\Species::CAT->value }}"
           class="species-option hidden" {{ old('pet_species') == \App\Utils\Enums\Species::CAT->value ? 'checked' : '' }}>
    <label for="species-cat" class="bg-yellow-100 flex flex-col items-center justify-center border-2 border-gray-300 px-4 py-6 rounded-lg cursor-pointer text-center">
        <img class="text-base mx-auto w-12 h-12 mb-2" src="{{ asset('/storage/site/icons/gato.png') }}" alt="Caninos" title="Caninos">
        <span class="block text-lg text-yellow-600 font-bold">Gato</span>
    </label>

    <!-- Undetermined Option -->
    <input type="radio" id="species-any" name="pet_species" value="{{ \App\Utils\Enums\Species::ANY->value }}"
           class="species-option hidden" {{ old('pet_species') == \App\Utils\Enums\Species::ANY->value ? 'checked' : '' }}>
    <label for="species-any" class="bg-gray-100 flex flex-col items-center justify-center border-2 border-gray-300 px-4 py-6 rounded-lg cursor-pointer text-center">
        <svg class="text-gray-600 w-12 h-12 mb-4" fill="currentColor"  viewBox="0 0 16 16">
          <path d="M8 0a1 1 0 0 1 1 1v5.3l4.6-2.7a1 1 0 1 1 1 1.8L10 8l4.6 2.6a1 1 0 1 1-1 1.8L9 9.7V15a1 1 0 1 1-2 0V9.7l-4.6 2.7a1 1 0 1 1-1-1.8L6 8 1.4 5.4a1 1 0 0 1 1-1.8L7 6.3V1a1 1 0 0 1 1-1"/>
        </svg>
        <span class="block text-lg text-gray-600 font-bold">(Perro o Gato)</span>
    </label>
</div>
