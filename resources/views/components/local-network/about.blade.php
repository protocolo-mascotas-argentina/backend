@props(['title' => '¿Qué es una Red Local?'])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6']) }}>
    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $title }}</h2>

    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Una <strong>Red Local</strong> es un grupo de vecinos de una misma zona que se ayudan a encontrar
        mascotas perdidas y a que las encontradas vuelvan a casa. No hace falta experiencia ni mucho tiempo:
        cada ayuda es una misión chica que podés hacer en cinco minutos.
    </p>

    <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
        Cuando alguien busca a una mascota, es muy posible que en el proceso se encuentre con muchas otras parecidas,
        y que una de esas sea la tuya. En las Redes Locales, todos se ayudan entre todos.
    </p>

    <div class="mt-5">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Cómo funciona</h3>
        <ol class="mt-3 grid gap-3 sm:grid-cols-3">
            @foreach ([
                ['Te enterás', 'Cuando hay un caso en tu zona, aparece en tu red con su foto y lo que se sabe.'],
                ['Elegís una misión', 'Compartir un aviso, preguntar en una veterinaria, mirar con atención al pasar. Vos decidís cuál y cuándo.'],
                ['Tocás «Lo hice»', 'Así la familia sabe que hay vecinos ayudando, y vos ves cómo avanza cada caso.'],
            ] as $index => [$stepTitle, $stepBody])
                <li class="rounded-lg bg-green-50 dark:bg-green-900/20 p-4">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-green-600 text-sm font-bold text-white">{{ $index + 1 }}</span>
                    <p class="mt-2 text-sm font-semibold text-gray-900 dark:text-white">{{ $stepTitle }}</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $stepBody }}</p>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="mt-5">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Para qué sirve</h3>
        <ul class="mt-2 space-y-1.5 text-sm text-gray-600 dark:text-gray-300 list-disc list-inside">
            <li>Que más ojos del barrio miren cada caso en las primeras horas, que son las que más cuentan.</li>
            <li>Transformar las ganas de ayudar en acciones concretas y cercanas.</li>
            <li>Que quien está buscando a su mascota no lo haga solo.</li>
        </ul>
    </div>

    <div class="mt-5 rounded-lg bg-gray-50 dark:bg-gray-900/40 p-4">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Tu privacidad y tu consentimiento</h3>
        <ul class="mt-2 space-y-1.5 text-sm text-gray-600 dark:text-gray-300 list-disc list-inside">
            <li>Nadie es agregado automáticamente: sumarte siempre es una decisión tuya.</li>
            <li>No compartimos tu identidad ni tus datos de contacto con otros integrantes.</li>
            <li>Las misiones nunca muestran direcciones exactas, solo el barrio.</li>
            <li>Podés salir de la red en cualquier momento.</li>
        </ul>
    </div>
</div>
