@if (count($newsletterAudiences) > 0)
    <div class="mt-10 pt-6 border-t border-gray-200" id="boletines">
        <h3 class="text-lg font-semibold text-gray-800">Boletines por correo</h3>
        <p class="text-sm text-gray-600 mt-1">
            Elegí qué boletines querés recibir. Son opcionales e independientes de los avisos sobre tus publicaciones,
            que seguirás recibiendo igual.
        </p>

        <form method="POST" action="{{ route('newsletter.preferences.update') }}" class="mt-4 space-y-4">
            @csrf
            @method('PUT')

            @foreach ($newsletterAudiences as $audience)
                @php($subscription = $newsletterPreferences->get($audience->value))
                <label class="flex items-start gap-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50">
                    <input type="checkbox" name="audiences[]" value="{{ $audience->value }}"
                           @checked(collect(old('audiences', $newsletterSelected))->contains($audience->value))
                           class="mt-1 rounded text-blue-600 border-gray-300 focus:ring focus:ring-blue-200">
                    <span>
                        <span class="block text-sm font-medium text-gray-800">{{ $audience->label() }}</span>
                        <span class="block text-sm text-gray-600">{{ $audience->description() }}</span>

                        @if ($subscription?->isAwaitingConfirmation())
                            <span class="mt-1 inline-block text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded px-2 py-0.5">
                                Te enviamos un correo para confirmar. Revisá tu bandeja y el spam.
                            </span>
                        @elseif ($subscription?->isSubscribed())
                            <span class="mt-1 inline-block text-xs text-green-700 bg-green-50 border border-green-200 rounded px-2 py-0.5">
                                Suscripción activa desde {{ $subscription->confirmed_at?->format('d/m/Y') }}
                            </span>
                        @endif
                    </span>
                </label>
            @endforeach

            <p class="text-xs text-gray-500 leading-relaxed">
                {{ $newsletterConsentText }}
            </p>

            @error('audiences') <p class="text-red-500 text-sm">{{ $message }}</p> @enderror

            <button type="submit"
                    class="bg-blue-600 text-white px-5 py-2.5 rounded-lg hover:bg-blue-700 transition font-medium shadow-md">
                Guardar boletines
            </button>
        </form>
    </div>
@endif
