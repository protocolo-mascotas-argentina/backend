<div id="background-btn" class="text-center text-gray-600 dark:text-gray-300 p-4 border-2 rounded border-dashed border-gray-600 dark:border-gray-500 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700 transition text-xl font-bold">
    <svg class="h-8 w-8 mr-1 fill-current text-gray-600 dark:text-gray-300 inline" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
        <path d="M390.979 211c-5.852 0-11.446 1.123-16.579 3.164C369.19 195.075 351.697 181 330.979 181c-11.515 0-22.033 4.347-30 11.486-7.967-7.139-18.485-11.486-30-11.486-5.257 0-10.307.906-15 2.57V135c0-24.813-20.187-45-45-45s-45 20.187-45 45v132.365c-7.241-7.241-13.183-13.182-13.183-13.182-16.635-16.636-43.566-17.587-61.276-2.197-17.797 15.378-20.667 42.181-6.534 61.02.16.214.326.423.498.627l66.717 79.681c7.245 8.652 17.699 14.014 26.922 18.744 6.712 3.442 16.856 8.645 16.856 11.946V467c0 24.813 20.187 45 45 45h120c24.813 0 45-20.187 45-45v-31c0-5.934 5.698-13.083 11.73-20.651 8.563-10.744 18.27-22.922 18.27-39.349V256c0-24.813-20.187-45-45-45zm3.27 185.651c-8.563 10.744-18.27 22.922-18.27 39.349v31c0 8.271-6.729 15-15 15h-120c-8.271 0-15-6.729-15-15v-42.997c0-21.631-19.169-31.462-33.167-38.641-7.015-3.598-14.268-7.317-17.61-11.309l-66.415-79.321c-4.487-6.263-3.486-15.007 2.379-20.075 5.903-5.131 14.872-4.807 20.417.738 0 0 36.344 36.345 38.798 38.794 9.41 9.392 25.597 2.733 25.597-10.616V135c0-8.271 6.729-15 15-15s15 6.729 15 15v121c0 8.284 6.716 15 15 15s15-6.716 15-15v-30c0-8.271 6.729-15 15-15s15 6.729 15 15v30c0 8.284 6.716 15 15 15s15-6.716 15-15v-30c0-8.271 6.729-15 15-15s15 6.729 15 15v30c0 8.284 6.716 15 15 15s15-6.716 15-15c0-8.271 6.729-15 15-15s15 6.729 15 15v120h.001c0 5.934-5.698 13.083-11.73 20.651z"/>
    </svg>
    Personalizá tu aviso
    <p class="text-sm font-light text-gray-500 dark:text-gray-400 mt-2">En Misión Mascota no pedimos dinero ni cobramos por recibir tu publicación. Si querés colaborar personalizando tu aviso, nos ayudás a mantener el servicio y seguir llegando a más hogares.</p>
</div>
<div id="background-box" class="hidden">
    <p class="p-4 rounded border-2 border-dashed border-indigo-500 dark:border-indigo-400 text-indigo-500 dark:text-indigo-400 mb-4">El valor de un tema es $ 1499.- pesos argentinos</p>
    <button id="no-background-btn" class="text-center text-gray-600 dark:text-gray-300 p-4 border-2 rounded border border-gray-600 dark:border-gray-500 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700 transition text-xl font-bold w-full mb-4">
        Sin personalizar
    </button>
    <div class="flex flex-wrap gap-4">
        <input id="background_id" type="hidden" name="background_id" value="">
        @foreach ($backgrounds as $background)
            <div
                class="w-32 h-32 bg-center bg-cover cursor-pointer flex items-center justify-center text-white text-3xl font-bold"
                style="background-image: url('{{ $background->getThumbnailURL() }}'); text-shadow: 0 0 5px rgba(0, 0, 0, 0.7);"
                x-data @click="setBackground($el, @js($background->getThumbnailURL()), @js((string) $background->id))">
                {{ $background->name }}
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script @cspNonce>
document.addEventListener("DOMContentLoaded", () => {
    const backgroundBtn = document.getElementById("background-btn");
    const backgroundBox = document.getElementById("background-box");
    const noBackgroundBtn = document.getElementById("no-background-btn");

    backgroundBox.classList.add("hidden");

    backgroundBtn.addEventListener("click", () => {
        backgroundBox.classList.remove("hidden");
        backgroundBtn.classList.add("hidden");
    });

    noBackgroundBtn.addEventListener("click", (event) => {
        event.preventDefault();
        backgroundBox.classList.add("hidden");
        backgroundBtn.classList.remove("hidden");
        document.getElementById("background_id").value = "";
        document.getElementById('page-bg').style.backgroundImage = "";
        document.getElementById('page-bg').classList.remove('bg-blend-multiply', 'bg-white/50', 'dark:bg-gray-900/80');
    });

});

function setBackground(element, url, backgroundId) {
    // Remove red border from all items
    document.querySelectorAll('.bg-selected').forEach(item => {
        item.classList.remove('bg-selected');
    });

    // Add red border to the selected item
    element.classList.add('bg-selected');

    // Set background image of the target div
    document.getElementById('page-bg').style.backgroundImage = `url('${url}')`;
    document.getElementById('page-bg').style.backgroundRepeat = 'repeat';
    document.getElementById('page-bg').classList.add('bg-blend-multiply', 'bg-white/50', 'dark:bg-gray-900/80');

    // Update hidden input with the selected background ID
    document.getElementById('background_id').value = backgroundId;
}
</script>
@endpush

@push('head')
<style @cspNonce>
    .bg-selected {
        border: 3px solid #d94242;
        border-radius: 5px;
    }
</style>
@endpush
