<div>

    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">

        <div class="flex items-center">
            <svg class="inline align-text-middle w-6 h-6 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/></svg>
            <h1 class="inline text-2xl font-semibold leading-none">Nivel de Privacidad</h1>
        </div>

        <x-info-paragraph>
            ¿Quiénes podrán acceder a tus datos de contacto?
        </x-info-paragraph>

        <x-help-icon id="privacy-level" />
        <x-help-text id="privacy-level" title="Nivel de privacidad">Tené en cuenta que esto sólo afecta a la visibilidad de tus datos de contacto, mientras que el aviso con los datos de la mascota será visible públicamente. En todos los niveles, si otra familia tiene un aviso muy parecido y la comunidad confirma el parecido, ustedes dos pueden ver los datos de contacto del otro.</x-help-text>

    </div>

    <input type="radio" id="PRIVACY-PICKER-1" name="privacy_level" value="1" class="privacy-level-option radio-plan hidden">
    <label for="PRIVACY-PICKER-1" class="border-2 border-gray-300 w-full px-4 py-3 block rounded-lg cursor-pointer mb-3 relative">
        <div class="flex">
            <span class="w-32">
                <svg class="fill-current text-indigo-600 w-12 h-12 mr-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46"/></svg>
            </span>
            <div class="w-full pb-6 md:pb-0">
                <span class="block text-lg text-gray-800 font-bold">Todos</span>
                <span class="text-sm text-gray-600">Quiero que mis datos de contacto estén públicos y visibles para cualquiera que vea el aviso.</span>
            </div>
        </div>
    </label>

    <input type="radio" id="PRIVACY-PICKER-2" name="privacy_level" value="2" class="privacy-level-option radio-plan hidden">
    <label for="PRIVACY-PICKER-2" class="border-2 border-gray-300 w-full px-4 py-3 block rounded-lg cursor-pointer mb-3 relative">
        <div class="flex">
            <span class="w-32">
                <svg class="text-indigo-600 w-12 h-12 mr-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
            </span>
            <div class="w-full pb-6 md:pb-0">
                <span class="block text-lg text-gray-800 font-bold">Sólo Comunidad</span>
                <span class="text-sm text-gray-600">Quiero que mis datos de contacto estén visibles sólo para la comunidad de usuarios registrados.</span>
            </div>
        </div>
    </label>

    <input type="radio" id="PRIVACY-PICKER-3" name="privacy_level" value="3" class="privacy-level-option radio-plan hidden" checked>
    <label for="PRIVACY-PICKER-3" class="border-2 border-gray-300 w-full px-4 py-3 block rounded-lg cursor-pointer mb-3 relative">
        <div class="flex">
            <span class="w-32">
                <svg class="text-indigo-600 w-12 h-12 mr-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
            </span>
            <div class="w-full pb-6 md:pb-0">
                <span class="block text-lg text-gray-800 font-bold">Sólo Equipo y Coincidencias</span>
                <span class="text-sm text-gray-600">Quiero que mis datos de contacto no se muestren en el aviso. Los ven el equipo de Misión Mascota y las familias con un aviso que coincide con el mío.</span>
            </div>
        </div>
    </label>
</div>


@pushonce('head')
@vite(['resources/css/custom-selector.css'])
@endpushonce
