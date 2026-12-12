@extends('layouts.landing')

@section('title', $pet ? 'Escribile a la familia' : 'Escribile al equipo')

@section('content')

    @include('landing.header')

    <div class="py-8 sm:py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <a href="{{ $pet ? route('pet.profile', $pet) : route('inbox.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-base-content/60 hover:underline">
                ← {{ $pet ? 'Volver a la publicación' : 'Volver a la bandeja' }}
            </a>

            <div class="flex flex-col gap-5 rounded-box border border-base-300 bg-base-100 p-5 sm:p-6">
                @if ($pet)
                    <div class="flex items-center gap-3">
                        @if ($post->getThumbnailURL())
                            <img src="{{ $post->getThumbnailURL() }}" alt="" class="h-14 w-14 rounded-full object-cover">
                        @endif
                        <div class="min-w-0">
                            <h1 class="text-lg font-bold text-base-content">Escribile a la familia{{ $pet->name ? ' de '.$pet->name : '' }}</h1>
                            <p class="text-xs text-base-content/60">{{ $pet->referenceCompact() }}</p>
                        </div>
                    </div>
                @else
                    <div>
                        <h1 class="text-lg font-bold text-base-content">Escribile al equipo de Misión Mascota</h1>
                        <p class="text-sm text-base-content/70">Consultas sobre tu publicación, tu cuenta o cualquier cosa en la que te podamos ayudar.</p>
                    </div>
                @endif

                @include('admin._flash')

                @if ($blocker)
                    <p class="rounded-lg bg-base-200 px-4 py-3 text-sm text-base-content/70" data-start-blocker>{{ $blocker }}</p>
                @else
                    @if ($pet)
                        <ul class="list-inside list-disc space-y-1 rounded-lg bg-base-200 px-4 py-3 text-xs text-base-content/70">
                            <li>Tu mensaje le llega a la familia sin que ninguno vea los datos de contacto del otro.</li>
                            <li>Contá dónde y cuándo la viste, y cualquier detalle que ayude a reconocerla.</li>
                            <li>Nunca pidas ni envíes dinero. Si alguien te lo pide, reportá el mensaje.</li>
                            @unless ($ownerHasAccount)
                                <li>La familia todavía no tiene cuenta: el equipo ve tu mensaje y se lo hace llegar.</li>
                            @endunless
                        </ul>
                    @endif

                    <form method="POST" action="{{ $pet ? route('inbox.start', $pet) : route('inbox.team.store') }}" class="flex flex-col gap-3">
                        @csrf
                        <label for="inbox-compose" class="text-sm font-medium text-base-content">Tu mensaje</label>
                        <textarea id="inbox-compose" name="body" rows="6" required
                                  maxlength="{{ \App\Http\Requests\SendInboxMessageRequest::MAX_LENGTH }}"
                                  class="dui-textarea dui-textarea-bordered w-full text-sm"
                                  placeholder="{{ $pet ? 'Hola, creo que vi a esta mascota…' : 'Hola, quería consultarles…' }}">{{ old('body') }}</textarea>
                        <button type="submit" class="dui-btn dui-btn-primary self-end">Enviar mensaje</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
