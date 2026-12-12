<div class="px-5 pb-5">
    <div id="links-btn" class="text-center text-gray-600 p-4 border-2 rounded border-dashed border-gray-600 cursor-pointer hover:bg-gray-100 transition text-xl font-bold">
        <svg class="h-8 w-8 mr-1 fill-current text-gray-600 inline" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
            <path d="M390.979 211c-5.852 0-11.446 1.123-16.579 3.164C369.19 195.075 351.697 181 330.979 181c-11.515 0-22.033 4.347-30 11.486-7.967-7.139-18.485-11.486-30-11.486-5.257 0-10.307.906-15 2.57V135c0-24.813-20.187-45-45-45s-45 20.187-45 45v132.365c-7.241-7.241-13.183-13.182-13.183-13.182-16.635-16.636-43.566-17.587-61.276-2.197-17.797 15.378-20.667 42.181-6.534 61.02.16.214.326.423.498.627l66.717 79.681c7.245 8.652 17.699 14.014 26.922 18.744 6.712 3.442 16.856 8.645 16.856 11.946V467c0 24.813 20.187 45 45 45h120c24.813 0 45-20.187 45-45v-31c0-5.934 5.698-13.083 11.73-20.651 8.563-10.744 18.27-22.922 18.27-39.349V256c0-24.813-20.187-45-45-45zm3.27 185.651c-8.563 10.744-18.27 22.922-18.27 39.349v31c0 8.271-6.729 15-15 15h-120c-8.271 0-15-6.729-15-15v-42.997c0-21.631-19.169-31.462-33.167-38.641-7.015-3.598-14.268-7.317-17.61-11.309l-66.415-79.321c-4.487-6.263-3.486-15.007 2.379-20.075 5.903-5.131 14.872-4.807 20.417.738 0 0 36.344 36.345 38.798 38.794 9.41 9.392 25.597 2.733 25.597-10.616V135c0-8.271 6.729-15 15-15s15 6.729 15 15v121c0 8.284 6.716 15 15 15s15-6.716 15-15v-30c0-8.271 6.729-15 15-15s15 6.729 15 15v30c0 8.284 6.716 15 15 15s15-6.716 15-15v-30c0-8.271 6.729-15 15-15s15 6.729 15 15v30c0 8.284 6.716 15 15 15s15-6.716 15-15c0-8.271 6.729-15 15-15s15 6.729 15 15v120h.001c0 5.934-5.698 13.083-11.73 20.651z"/>
        </svg>
        Agregar Enlaces
        <p class="text-sm font-light text-gray-500 mt-2">Si ya publicaste a tu mascota en otros sitios y redes sociales, por favor agregá los enlaces acá.</p>
    </div>
    <div id="links-box" class="hidden">
        <x-input id="link_instagram" label="Instagram" name="link_instagram" placeholder="https://" />
        <x-input id="link_facebook" label="Facebook" name="link_facebook" placeholder="https://" />
        <x-input id="link_other" label="Otra fuente" name="link_other" placeholder="https://" />
    </div>
</div>

@push('scripts')
<script @cspNonce type="text/javascript">
document.addEventListener("DOMContentLoaded", () => {

    document.getElementById("links-box").classList.add("hidden");

    document.getElementById("links-btn").addEventListener("click", function() {
        document.getElementById("links-box").classList.remove("hidden");
        document.getElementById("links-btn").classList.add("hidden");
    });

});
</script>
@endpush
