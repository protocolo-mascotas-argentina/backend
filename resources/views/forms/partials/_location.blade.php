<x-state-select id="location_state" label="Provincia" name="location_state" required :selected="old('location_state')" />

<x-input id="city" label="Ciudad" name="location_city" placeholder="Ciudad" required />

<x-input id="zone" label="Barrio / Zona" name="location_zone" placeholder="Barrio / Zona" required />

<div id="location-details-btn" class="text-center text-gray-700 dark:text-gray-200 p-4 border-2 rounded border-dashed border-gray-600 dark:border-gray-500 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700 transition text-xl font-bold">
    <svg class="h-8 w-8 mr-1 fill-current text-gray-700 dark:text-gray-200 inline" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
        <path d="M390.979 211c-5.852 0-11.446 1.123-16.579 3.164C369.19 195.075 351.697 181 330.979 181c-11.515 0-22.033 4.347-30 11.486-7.967-7.139-18.485-11.486-30-11.486-5.257 0-10.307.906-15 2.57V135c0-24.813-20.187-45-45-45s-45 20.187-45 45v132.365c-7.241-7.241-13.183-13.182-13.183-13.182-16.635-16.636-43.566-17.587-61.276-2.197-17.797 15.378-20.667 42.181-6.534 61.02.16.214.326.423.498.627l66.717 79.681c7.245 8.652 17.699 14.014 26.922 18.744 6.712 3.442 16.856 8.645 16.856 11.946V467c0 24.813 20.187 45 45 45h120c24.813 0 45-20.187 45-45v-31c0-5.934 5.698-13.083 11.73-20.651 8.563-10.744 18.27-22.922 18.27-39.349V256c0-24.813-20.187-45-45-45zm3.27 185.651c-8.563 10.744-18.27 22.922-18.27 39.349v31c0 8.271-6.729 15-15 15h-120c-8.271 0-15-6.729-15-15v-42.997c0-21.631-19.169-31.462-33.167-38.641-7.015-3.598-14.268-7.317-17.61-11.309l-66.415-79.321c-4.487-6.263-3.486-15.007 2.379-20.075 5.903-5.131 14.872-4.807 20.417.738 0 0 36.344 36.345 38.798 38.794 9.41 9.392 25.597 2.733 25.597-10.616V135c0-8.271 6.729-15 15-15s15 6.729 15 15v121c0 8.284 6.716 15 15 15s15-6.716 15-15v-30c0-8.271 6.729-15 15-15s15 6.729 15 15v30c0 8.284 6.716 15 15 15s15-6.716 15-15v-30c0-8.271 6.729-15 15-15s15 6.729 15 15v30c0 8.284 6.716 15 15 15s15-6.716 15-15c0-8.271 6.729-15 15-15s15 6.729 15 15v120h.001c0 5.934-5.698 13.083-11.73 20.651z"/>
    </svg>
    Agregar Calle
    <p class="text-sm font-light text-gray-600 dark:text-gray-300 mt-2">La ubicación exacta no se hace pública y se utiliza para mejorar la precisión de la búsqueda.</p>
</div>
<div id="location-details-box" class="hidden">

    <p class="text-sm font-light text-blue-700 mt-2 border border-blue-700 border-dashed p-2 py-3 rounded text-center bg-blue-50" title="Datos de localización protegidos">
        <svg class="h-6 w-6 mr-1 text-blue-700 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
        </svg>
        La ubicación exacta no se hace pública y se utiliza para mejorar la precisión de la búsqueda.
    </p>

    <x-input id="postal_code" label="Código Postal" name="location_postal_code" placeholder="Código Postal" />

    <x-input id="street" label="Calle" name="location_street" placeholder="Calle" />

    <x-input id="number" label="Altura" name="location_number" placeholder="Altura" />

    <x-input id="extra" label="Entrecalles / Esquina" name="location_extra" placeholder="Entrecalles / Esquina" />

</div>

@push('scripts')
<script @cspNonce type="text/javascript">
document.addEventListener("DOMContentLoaded", () => {

    document.getElementById("location-details-box").classList.add("hidden");

    document.getElementById("location-details-btn").addEventListener("click", function() {
        document.getElementById("location-details-box").classList.remove("hidden");
        document.getElementById("location-details-btn").classList.add("hidden");
    });

});
</script>
@endpush
