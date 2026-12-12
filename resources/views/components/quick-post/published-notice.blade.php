@if($visible)
    <div class="flex flex-col gap-4">
        @if($unverified)
            <div class="flex flex-col gap-1 rounded-2xl border-2 border-amber-300 bg-amber-50 px-5 py-4 dark:border-amber-700 dark:bg-amber-900/20">
                <p class="text-base font-bold text-gray-900 dark:text-white">Confirmá tu e-mail para que tu aviso siga visible</p>
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Te mandamos un mail a <strong>{{ $email }}</strong>. Tu aviso ya está publicado; si no lo confirmás en {{ $hideHours }} horas, lo ocultamos hasta que lo hagas.
                </p>
                <a href="{{ route('verification.notice') }}" class="self-start text-sm font-semibold text-amber-800 underline dark:text-amber-300">¿No te llegó? Pedí otro</a>
            </div>
        @endif

        @if($phone)
            <div x-data="{ editing: @js($errors->has('contact_phone')) }"
                 class="flex flex-col gap-2 rounded-2xl border border-gray-200 bg-white px-5 py-4 dark:border-gray-700 dark:bg-gray-800">
                @if(session('phone_corrected'))
                    <p class="text-sm font-semibold text-green-700 dark:text-green-400">Listo, ahora te contactan al {{ session('phone_corrected') }}.</p>
                @endif
                <div class="flex flex-wrap items-center justify-between gap-3" x-show="!editing">
                    <p class="text-base text-gray-800 dark:text-gray-200">
                        Te van a contactar al <strong class="whitespace-nowrap" data-phone-read-back>{{ $phoneDisplay }}</strong>.
                    </p>
                    <button type="button" @click="editing = true" class="rounded-full border-2 border-gray-300 px-4 py-1.5 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100 dark:hover:bg-gray-700">
                        Corregir
                    </button>
                </div>
                <form x-show="editing" x-cloak method="POST" action="{{ route('quick-post.phone.update', ['token' => $formSubmission->event_id]) }}" class="flex flex-col gap-2">
                    @csrf
                    @method('PUT')
                    <label for="corrected_phone" class="text-sm font-semibold text-gray-900 dark:text-gray-100">Celular con código de área</label>
                    <div class="flex flex-wrap gap-2">
                        <input id="corrected_phone" name="contact_phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('contact_phone', $phone) }}"
                               class="min-w-0 flex-1 rounded-lg border-2 border-gray-300 bg-white px-4 py-2.5 text-base text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-indigo-400 dark:focus:ring-indigo-900" />
                        <button type="submit" class="rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Guardar</button>
                    </div>
                    @error('contact_phone')
                        <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </form>
            </div>
        @endif

        @if($instructionSet)
            <details class="rounded-2xl border border-gray-200 bg-white px-5 py-4 dark:border-gray-700 dark:bg-gray-800">
                <summary class="cursor-pointer text-base font-bold text-gray-900 dark:text-white">{{ $instructionSet->headline }}</summary>
                <ul class="mt-3 flex flex-col gap-3">
                    @foreach($instructionSet->items as $item)
                        <li class="text-sm text-gray-700 dark:text-gray-300">
                            <strong class="text-gray-900 dark:text-white">{{ $item->title }}.</strong> {{ $item->body }}
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
@endif
