<div>
    <article class="flex flex-col items-start justify-between bg-gray-50 p-3 rounded-xl">
        <div class="relative w-full">
            @if(!empty($attributes['thumbnail']))
                <img alt="Foto" src="{{ $attributes['thumbnail'] }}" alt="" class="aspect-[1/1] w-full rounded-2xl bg-gray-100 object-contain sm:aspect-[1/1] lg:aspect-[1/1]">
            @endif
            <div class="rounded-2xl ring-1 ring-inset ring-gray-900/10"></div>
        </div>
        <div class="max-w-xl">
            <div class="mt-8 flex items-center gap-x-4 text-xs">
                <time datetime="{{ $attributes['created_at'] }}" class="text-gray-500">{{ $attributes['created_at'] }}</time>
                <span class="text-gray-500">{{ Carbon\Carbon::parse($attributes['created_at'])->diffForHumans() }}</span>
                @switch($attributes['type'])
                @case(\App\Utils\Enums\FormType::LOST_DOG->value)
                <span class="relative z-10 rounded-full font-bold bg-red-50 px-3 py-1.5 text-red-600 hover:bg-gray-100">Canino Perdido</span>
                @break
                @case(\App\Utils\Enums\FormType::FOUND_DOG->value)
                <span class="relative z-10 rounded-full font-bold bg-green-50 px-3 py-1.5 text-green-600 hover:bg-gray-100">Canino Encontrado</span>
                @break
                @case(\App\Utils\Enums\FormType::SEEN_DOG->value)
                <span class="relative z-10 rounded-full font-bold bg-blue-50 px-3 py-1.5 text-blue-600 hover:bg-gray-100">Canino Avistado</span>
                @break
                @case(\App\Utils\Enums\FormType::REUNITED_DOG->value)
                <span class="relative z-10 rounded-full font-bold bg-pink-50 px-3 py-1.5 text-pink-600 hover:bg-gray-100">Reencuentro</span>
                @break

                @case(\App\Utils\Enums\FormType::LOST_CAT->value)
                <span class="relative z-10 rounded-full font-bold bg-red-50 px-3 py-1.5 text-red-600 hover:bg-gray-100">Felino Perdido</span>
                @break
                @case(\App\Utils\Enums\FormType::FOUND_CAT->value)
                <span class="relative z-10 rounded-full font-bold bg-green-50 px-3 py-1.5 text-green-600 hover:bg-gray-100">Felino Encontrado</span>
                @break
                @case(\App\Utils\Enums\FormType::SEEN_CAT->value)
                <span class="relative z-10 rounded-full font-bold bg-blue-50 px-3 py-1.5 text-blue-600 hover:bg-gray-100">Felino Avistado</span>
                @break
                @case(\App\Utils\Enums\FormType::REUNITED_CAT->value)
                <span class="relative z-10 rounded-full font-bold bg-pink-50 px-3 py-1.5 text-pink-600 hover:bg-gray-100">Reencuentro</span>
                @break

                @case(\App\Utils\Enums\FormType::REUNITED_PET->value)
                <span class="relative z-10 rounded-full font-bold bg-pink-50 px-3 py-1.5 text-pink-600 hover:bg-gray-100">Reencuentro</span>
                @break
                @case(\App\Utils\Enums\FormType::SEEN_PET->value)
                <span class="relative z-10 rounded-full font-bold bg-blue-50 px-3 py-1.5 text-blue-600 hover:bg-gray-100">Mascota Avistada</span>
                @break

                @case(\App\Utils\Enums\FormType::CREDENTIAL_DOG->value)
                <span class="relative z-10 rounded-full font-bold bg-indigo-50 px-3 py-1.5 text-indigo-600 hover:bg-gray-100">Documento Canino</span>
                @break
                @case(\App\Utils\Enums\FormType::CREDENTIAL_CAT->value)
                <span class="relative z-10 rounded-full font-bold bg-indigo-50 px-3 py-1.5 text-indigo-600 hover:bg-gray-100">Documento Felino</span>
                @break
                @endswitch
            </div>
            <div class="group relative">
                <h3 class="mt-3 text-2xl font-semibold leading-6 text-gray-900">

                        <span class=""></span>
                        {{ $attributes['title'] }}

                </h3>
                <pre class="my-3 px-3 py-1 text-indigo-400 border border-dashed border-indigo-400 bg-indigo-50 rounded text-md font-mono">{{ $attributes['event_id'] }}</pre>
                <p class="mt-5 line-clamp-3 text-sm leading-6 text-gray-600">{{ $attributes['story'] }}</p>
            </div>
            @if(!empty($attributes['area']))
            <div class="relative mt-8 flex items-center gap-x-4">
                <svg class="h-10 w-10 rounded-full" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                </svg>
                <div class="text-sm leading-6">
                    <p class="font-semibold text-gray-900">

                            <span class=""></span>
                            {{ $attributes['area'] }}

                    </p>
                </div>
            </div>
            @endif

            @if(!in_array($attributes['type'], [\App\Utils\Enums\FormType::CREDENTIAL_DOG->value, \App\Utils\Enums\FormType::CREDENTIAL_CAT->value]))
                <div class="relative mt-8 flex items-center">
                @if($attributes['petId'])
                <a href="{{ route('pet.profile', $attributes['petId']) }}" class="w-full text-center rounded-md bg-indigo-600 px-3.5 py-3 text-xl font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Ver Publicación</a>
                @else
                <div class="border-l-4 border-yellow-400 bg-yellow-50 p-4 w-full">
                  <div class="flex">
                    <div class="flex-shrink-0">
                      <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                      </svg>
                    </div>
                    <div class="ml-3">
                      <p class="text-sm text-yellow-700">
                        Publicación pendiente de procesamiento.
                      </p>
                    </div>
                  </div>
                </div>
                @endif
                </div>
            @endif

            @auth
            <div class="relative mt-8 flex items-center gap-x-4">
                @if(!empty($attributes['facebookURL']))
                <a class="p-2 rounded-md bg-blue-100 border border-1 border-gray-100" target="_blank" href="{{ $attributes['facebookURL'] }}">Facebook</a>
                @endif

                @if(!empty($attributes['instagramURL']))
                <a class="p-2 rounded-md bg-yellow-100 border border-1 border-gray-100" target="_blank" href="{{ $attributes['instagramURL'] }}">Instagram</a>
                @endif

                @if(!empty($attributes['otherURL']))
                <a class="p-2 rounded-md bg-indigo-100 border border-1 border-gray-100" target="_blank" href="{{ $attributes['otherURL'] }}">Otro Enlace</a>
                @endif
            </div>
            @endauth

            @can('view form submissions')
            <div class="relative mt-8 items-center gap-x-4 bg-gray-100 p-4 rounded-xl">
                <div class="text-gray-500 text-xs mb-2">Comentarios Internos del Usuario para el Equipo</div>
                <div class="text-gray-700 text-md">{{ $attributes['internal_comments'] ?? '' }}</div>
            </div>
            @endcan

            @can('delete form submissions')
            @if(empty($attributes['petId']))
            @if(in_array($attributes['type'], [\App\Utils\Enums\FormType::LOST_DOG->value, \App\Utils\Enums\FormType::LOST_CAT->value]))
            <div class="relative mt-8 flex items-center">
            <a href="{{ route('admin.submissions.destroy-form', $attributes['id']) }}" class="w-full w-10 text-center rounded-md bg-red-600 px-3.5 py-3 text-xl font-semibold text-white shadow-sm hover:bg-red-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">Eliminar Publicación</a>
            </div>
            @endif
            @endif
            @endcan

        </div>
    </article>
</div>
