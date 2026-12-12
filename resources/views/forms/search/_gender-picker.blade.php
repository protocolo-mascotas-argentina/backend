<h1 class="text-center text-gray-600">Sexo</h1>
<div class="grid grid-cols-3 gap-4 my-4">
    <!-- Female Option -->
    <input type="radio" id="gender-female" name="pet_gender" value="{{ \App\Utils\Enums\Gender::FEMALE->value }}"
           class="gender-option hidden" {{ old('pet_gender') == \App\Utils\Enums\Gender::FEMALE->value ? 'checked' : '' }}>
    <label for="gender-female" class="bg-pink-100 flex flex-col items-center justify-center border-2 border-gray-300 px-4 py-6 rounded-lg cursor-pointer text-center">
        <svg class="text-pink-600 fill-current w-12 h-12 mb-4" fill="currentColor" viewBox="0 0 16 16">
          <path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8M3 5a5 5 0 1 1 5.5 5v2h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2v-2A5 5 0 0 1 3 5"/>
        </svg>
        <span class="block text-lg text-pink-600 font-bold">Hembra</span>
    </label>

    <!-- Male Option -->
    <input type="radio" id="gender-male" name="pet_gender" value="{{ \App\Utils\Enums\Gender::MALE->value }}"
           class="gender-option hidden" {{ old('pet_gender') == \App\Utils\Enums\Gender::MALE->value ? 'checked' : '' }}>
    <label for="gender-male" class="bg-blue-100 flex flex-col items-center justify-center border-2 border-gray-300 px-4 py-6 rounded-lg cursor-pointer text-center">
        <svg class="text-blue-600 w-12 h-12 mb-4" fill="currentColor" viewBox="0 0 16 16">
          <path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.7L9.9 6.8a5 5 0 1 1-.7-.7l4-4.1zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8"/>
        </svg>
        <span class="block text-lg text-blue-600 font-bold">Macho</span>
    </label>

    <!-- Undetermined Option -->
    <input type="radio" id="gender-undetermined" name="pet_gender" value="{{ \App\Utils\Enums\Gender::UNDETERMINED->value }}"
           class="gender-option hidden" {{ old('pet_gender') == \App\Utils\Enums\Gender::UNDETERMINED->value ? 'checked' : '' }}>
    <label for="gender-undetermined" class="bg-indigo-100 flex flex-col items-center justify-center border-2 border-gray-300 px-4 py-6 rounded-lg cursor-pointer text-center">
        <svg class="text-indigo-600 w-12 h-12 mb-4" fill="currentColor" viewBox="0 0 16 16">
          <path fill-rule="evenodd" d="M11.5 1a.5.5 0 0 1 0-1h4a.5.5 0 0 1 .5.5v4a.5.5 0 0 1-1 0V1.7l-3.5 3.5a4 4 0 0 1-3 5.8v2H10a.5.5 0 0 1 0 1H8.5v1.5a.5.5 0 0 1-1 0V14H6a.5.5 0 0 1 0-1h1.5v-2A4 4 0 1 1 11 4.3L14.3 1zm-1 4.3a3 3 0 1 0-5 3.4 3 3 0 0 0 5-3.4z"/>
        </svg>
        <span class="block text-lg text-indigo-600 font-bold">(Indistinto)</span>
    </label>
</div>
