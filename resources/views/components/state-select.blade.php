<x-select id="location_state" name="location_state" {{ $attributes }}>
    <option value="" {{ old('location_state', $selected) == '' ? 'selected' : '' }}></option>
    @foreach ($states as $value => $label)
        <option value="{{ $value }}" {{ old('location_state', $selected) == $value ? 'selected' : '' }}>{{ $label }}</option>
    @endforeach
</x-select>
