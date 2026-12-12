@props(['formSubmission'])

{{--
    On the success page of a quick post, once processing hands back the pet:
    the way into "Completá tu publicación". Lives inside the submission result
    component, whose Alpine scope carries `petId`.
--}}
@if($formSubmission->isQuickPost())
    <div x-show="petId !== null" x-cloak class="flex flex-col gap-2 rounded-2xl border-2 border-indigo-300 bg-indigo-50 px-5 py-4 dark:border-indigo-700 dark:bg-indigo-900/20">
        <p class="text-base font-bold text-gray-900 dark:text-white">Completá tu publicación</p>
        <p class="text-sm text-gray-700 dark:text-gray-300">
            Unos toques más (tamaño, color, más fotos) y el buscador compara tu aviso con muchos más casos.
        </p>
        <a :href="'{{ route('pet.completion.show', ['pet' => '__PET__']) }}'.replace('__PET__', petId)"
           class="self-start rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Completar ahora
        </a>
    </div>
@endif
