{{--
    Collar and id tag details.

    $requireChoice marks the collar answer as mandatory. The chapita is never
    asked on its own: a tag hangs from a collar, so unless the collar answer is
    "sí" the whole chapita block stays hidden and its select mirrors the collar
    answer ("no" -> "no", "no sé" -> "no sé"). The matcher then reads a real
    answer instead of a null, and the family is never asked about a tag on a
    pet that was not wearing anything.

    Optional: $pet (admin editor prefill), $requireChoice (defaults to false).
--}}
<x-select id="collar" label="¿Llevaba collar?" name="collar" :required="$requireChoice ?? false">
    <option value="" {{ old('collar', $pet->collar ?? '') == '' ? 'selected' : '' }}></option>
    <option value="{{ \App\Utils\Enums\Collar::YES->value }}" {{ old('collar', $pet->collar ?? '') == \App\Utils\Enums\Collar::YES->value ? 'selected' : '' }}>Sí</option>
    <option value="{{ \App\Utils\Enums\Collar::NO->value }}" {{ old('collar', $pet->collar ?? '') == \App\Utils\Enums\Collar::NO->value ? 'selected' : '' }}>No</option>
    <option value="{{ \App\Utils\Enums\Collar::UNDETERMINED->value }}" {{ old('collar', $pet->collar ?? '') == \App\Utils\Enums\Collar::UNDETERMINED->value ? 'selected' : '' }}>No Sé</option>
</x-select>

<div id="collar_details" style="display: {{ old('collar', $pet->collar ?? '') == \App\Utils\Enums\Collar::YES->value ? 'block' : 'none' }}">
    <x-color-picker class="mt-6" label="Color Principal del Collar" target="collar_color" :colors="$collarColors" default="{{ old('collar_color', $pet->collar_color ?? '') ?? '#000000' }}" nullable="true"></x-color-picker>

    <x-input id="collar_description" label="Descripción del collar" name="collar_description" placeholder="Descripción del collar" default="{{ $pet->collar_description ?? '' }}"/>
</div>

<div id="idtag_block" style="display: {{ old('collar', $pet->collar ?? '') == \App\Utils\Enums\Collar::YES->value ? 'block' : 'none' }}">
    <x-select id="idtag" label="Chapita Identificatoria" name="idtag" :required="$requireChoice ?? false">
        <option value="" {{ old('idtag', $pet->idtag ?? '') == '' ? 'selected' : '' }}></option>
        <option value="{{ \App\Utils\Enums\IdTag::YES->value }}" {{ old('idtag', $pet->idtag ?? '') == \App\Utils\Enums\IdTag::YES->value ? 'selected' : '' }}>Sí</option>
        <option value="{{ \App\Utils\Enums\IdTag::NO->value }}" {{ old('idtag', $pet->idtag ?? '') == \App\Utils\Enums\IdTag::NO->value ? 'selected' : '' }}>No</option>
        <option value="{{ \App\Utils\Enums\IdTag::UNDETERMINED->value }}" {{ old('idtag', $pet->idtag ?? '') == \App\Utils\Enums\IdTag::UNDETERMINED->value ? 'selected' : '' }}>No Sé</option>
    </x-select>

    <div id="idtag_details" data-idtag-yes style="display: {{ old('idtag', $pet->idtag ?? '') == \App\Utils\Enums\IdTag::YES->value ? 'block' : 'none' }}">
        <x-input id="idtag_description" label="Datos en la chapita" name="idtag_description" placeholder="datos en la chapita" default="{{ $pet->idtag_description ?? '' }}"/>
    </div>
</div>

@push('scripts')
<script @cspNonce>
    document.addEventListener('DOMContentLoaded', function () {
        const COLLAR_YES = @js(\App\Utils\Enums\Collar::YES->value);
        const IDTAG_YES = @js(\App\Utils\Enums\IdTag::YES->value);
        const IDTAG_REQUIRED = @js((bool) ($requireChoice ?? false));

        const collarSelect = document.getElementById('collar');
        const collarDetails = document.getElementById('collar_details');
        const idtagBlock = document.getElementById('idtag_block');
        const idtagSelect = document.getElementById('idtag');
        /*
            Everything that only makes sense once there is a chapita. The
            partial owns one such block; a form can mark its own with the same
            attribute (the found form asks for the name written on the tag).
        */
        const idtagDependents = document.querySelectorAll('[data-idtag-yes]');

        if (!collarSelect || !idtagSelect) { return; }

        /*
            What the family picked while a collar was present. Kept aside so
            flipping the collar answer away and back does not silently discard
            their chapita answer.
        */
        let idtagPick = collarSelect.value === COLLAR_YES ? idtagSelect.value : '';

        function toggleIdTagFields() {
            const display = idtagSelect.value === IDTAG_YES ? 'block' : 'none';
            idtagDependents.forEach(node => { node.style.display = display; });
        }

        function toggleCollarFields() {
            const hasCollar = collarSelect.value === COLLAR_YES;

            collarDetails.style.display = hasCollar ? 'block' : 'none';
            idtagBlock.style.display = hasCollar ? 'block' : 'none';

            idtagSelect.value = hasCollar ? idtagPick : collarSelect.value;

            /*
                A hidden select that is still marked required makes the browser
                refuse to submit a form it cannot even scroll the field into.
            */
            if (hasCollar && IDTAG_REQUIRED) {
                idtagSelect.setAttribute('required', 'required');
            } else {
                idtagSelect.removeAttribute('required');
            }

            toggleIdTagFields();
        }

        collarSelect.addEventListener('change', toggleCollarFields);

        idtagSelect.addEventListener('change', function () {
            if (collarSelect.value === COLLAR_YES) { idtagPick = idtagSelect.value; }
            toggleIdTagFields();
        });

        toggleCollarFields();
    });
</script>
@endpush
