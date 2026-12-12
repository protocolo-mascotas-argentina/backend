<div class="bg-gradient-to-r from-purple-600 to-teal-600 dark:from-purple-700 dark:to-teal-700">
    <div class="px-6 py-24 sm:py-32 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <h2 class="text-balance text-4xl font-semibold tracking-tight text-white sm:text-5xl">
                Agrupaciones de Rescate Animal
            </h2>
            <p class="mx-auto mt-6 max-w-xl text-pretty text-lg/8 text-purple-50">
                Grupos locales que trabajan juntos para reunir mascotas perdidas con sus familias. Conocé agrupaciones en tu zona o creá la tuya.
            </p>
            <div class="mt-10 flex items-center justify-center gap-x-6">
                <a
                    href="{{ route('gatherings.create') }}"
                    class="rounded-md bg-white px-3.5 py-2.5 text-sm font-semibold text-purple-600 shadow-sm hover:bg-purple-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white dark:shadow-none dark:bg-gray-100 dark:hover:bg-white"
                >
                    Crear Agrupación
                </a>
                <a
                    href="{{ route('gatherings.index') }}"
                    class="text-sm/6 font-semibold text-white hover:text-purple-100 transition"
                >
                    Ver Agrupaciones
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </div>
</div>
