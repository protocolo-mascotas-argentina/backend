<x-select id="reward_optin" label="Recompensa" name="reward_optin">
    <option value="" {{ old('reward_optin', '' ?? '') == '' ? 'selected' : '' }}></option>
    <option value="Y" {{ old('reward_optin', 'Y' ?? '') == 'Y' ? 'selected' : '' }}>Sí, acepto una recompensa</option>
    <option value="N" {{ old('reward_optin', 'N' ?? '') == 'N' ? 'selected' : '' }}>Mi recompensa es el reencuentro</option>
</x-select>

<div id="reward_details">
<x-select id="reward_type" label="Tipo de Recompensa" name="reward_type">
    <option value="" {{ old('reward_type', '' ?? '') == '' ? 'selected' : '' }}></option>
    <option value="A" {{ old('reward_type', 'A' ?? '') == 'A' ? 'selected' : '' }}>Acepto una mención especial</option>
    <option value="B" {{ old('reward_type', 'B' ?? '') == 'B' ? 'selected' : '' }}>Acepto $1000 (pesos mil) ahora</option>
    <option value="C" {{ old('reward_type', 'C' ?? '') == 'C' ? 'selected' : '' }}>Acepto $30000 (pesos treinta mil) bajo reencuentro</option>
</x-select>
</div>

@push('scripts')
<script @cspNonce>
    document.addEventListener('DOMContentLoaded', function () {
        rewardOptinSelect = document.getElementById('reward_optin');
        const rewardTypeDetails = document.getElementById('reward_details');

        function toggleRewardTypeField() {
            if (rewardOptinSelect.value === 'Y') {
                rewardTypeDetails.style.display = 'block';
            } else {
                rewardTypeDetails.style.display = 'none';
            }
        }

        rewardOptinSelect.addEventListener('change', toggleRewardTypeField);

        // Initialize visibility on page load
        toggleRewardTypeField();
    });
</script>
@endpush
