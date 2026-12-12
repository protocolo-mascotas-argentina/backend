<article class="dui-card overflow-hidden border border-base-300 bg-base-100 shadow-sm">
    <div class="flex flex-col gap-4 p-4 sm:p-5">

        <div class="flex items-start gap-4">
            <img src="{{ $credential->getThumbnailURL() }}" alt="{{ $credential->pet_name }}"
                 class="h-16 w-16 shrink-0 rounded-xl bg-base-200 object-cover sm:h-20 sm:w-20">

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="truncate text-lg font-bold sm:text-xl">{{ $credential->pet_name }}</h2>
                    <span class="dui-badge dui-badge-sm {{ $status->badgeClass() }}">{{ $status->label() }}</span>
                </div>

                <p class="mt-1 font-mono text-xs uppercase tracking-wide text-base-content/50">
                    {{ $credential->reference() }} · {{ $credential->plan->label() }}
                </p>

                <p class="mt-1 text-sm text-base-content/70">{{ $validityLine() }}</p>
            </div>
        </div>

        @if ($needsAttention())
            <div class="flex items-start gap-2 rounded-lg bg-warning/10 p-3 text-sm text-warning-content/90">
                <x-dashboard.icon name="warning" class="mt-0.5 h-4 w-4 text-warning" />
                <span>Renovala para que el QR vuelva a mostrar los datos de {{ $credential->pet_name }}.</span>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
            <a href="{{ $credential->publicUrl() }}" class="dui-btn dui-btn-sm dui-btn-outline w-full sm:w-auto">
                <x-dashboard.icon name="eye" class="h-4 w-4" /> Ver ficha
            </a>

            <a href="{{ route('pet.credential.pdf', ['petCredential' => $credential->token]) }}"
               class="dui-btn dui-btn-sm dui-btn-outline w-full sm:w-auto">
                <x-dashboard.icon name="poster" class="h-4 w-4" /> Credencial
            </a>

            <a href="{{ route('credential.renew.show', ['petCredential' => $credential->token]) }}"
               class="dui-btn dui-btn-sm w-full sm:w-auto {{ $needsAttention() ? 'dui-btn-primary' : 'dui-btn-outline' }}">
                <x-dashboard.icon name="refresh" class="h-4 w-4" /> Renovar
            </a>

            <a href="{{ route('credential.edit', ['petCredential' => $credential->token]) }}"
               class="dui-btn dui-btn-sm dui-btn-outline w-full sm:w-auto">
                <x-dashboard.icon name="pencil" class="h-4 w-4" /> Editar datos
            </a>

            <a href="{{ route('credential.report-lost', ['petCredential' => $credential->token]) }}"
               class="dui-btn dui-btn-sm dui-btn-outline dui-btn-error col-span-2 w-full sm:col-span-1 sm:w-auto">
                <x-dashboard.icon name="megaphone" class="h-4 w-4" /> Se perdió
            </a>
        </div>

        <details class="group rounded-lg border border-base-300 bg-base-200/40">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3 py-2 text-sm font-medium">
                <span class="flex items-center gap-2">
                    <x-dashboard.icon name="eye" class="h-4 w-4 text-base-content/50" />
                    Visibilidad: {{ $credential->exposure->label() }}
                </span>
                <span class="text-base-content/40 transition-transform group-open:rotate-180">▾</span>
            </summary>

            <form method="POST" action="{{ route('credential.settings.update', ['petCredential' => $credential->token]) }}"
                  class="flex flex-col gap-3 border-t border-base-300 p-3">
                @csrf
                @method('PUT')

                <div class="flex flex-col gap-2">
                    @foreach ($exposures as $exposure)
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg bg-base-100 p-3">
                            <input type="radio" name="exposure" value="{{ $exposure->value }}"
                                   class="dui-radio dui-radio-sm mt-0.5"
                                   @checked($credential->exposure === $exposure)>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium">{{ $exposure->label() }}</span>
                                <span class="block text-xs text-base-content/60">{{ $exposure->description() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <label class="flex cursor-pointer items-start gap-3 rounded-lg bg-base-100 p-3">
                    <input type="checkbox" name="direct_access" value="1" class="dui-checkbox dui-checkbox-sm mt-0.5"
                           @checked($credential->direct_access)>
                    <span class="min-w-0">
                        <span class="block text-sm font-medium">Permitir el acceso por número de IDM</span>
                        <span class="block text-xs text-base-content/60">
                            Con esto, quien tenga la credencial a mano puede abrir la ficha tecleando
                            {{ $credential->reference() }}, sin escanear el QR.
                        </span>
                    </span>
                </label>

                <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary self-start">Guardar visibilidad</button>
            </form>
        </details>
    </div>
</article>
