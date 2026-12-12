<x-select id="pet_gender" label="Sexo" name="pet_gender" required>
    <option value="" {{ old('pet_gender') == '' ? 'selected' : '' }}></option>
    <option value="{{ \App\Utils\Enums\Gender::FEMALE->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::FEMALE->value ? 'selected' : '' }}>Hembra</option>
    <option value="{{ \App\Utils\Enums\Gender::MALE->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::MALE->value ? 'selected' : '' }}>Macho</option>
    @if($includeUnknown)
        <option value="{{ \App\Utils\Enums\Gender::UNDETERMINED->value }}" {{ old('pet_gender') == \App\Utils\Enums\Gender::UNDETERMINED->value ? 'selected' : '' }}>No sé</option>
    @endif
</x-select>
