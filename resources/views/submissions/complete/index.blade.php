@extends('layouts.landing')

@section('content')

@include('landing.header')

<x-submission.result :form-submission="$formSubmission" accent="secondary" cta-label="Ver Publicación de Mascota">

    <x-slot:afterCta>
        <x-quick-post.published-notice :form-submission="$formSubmission" />

        <x-quick-post.completion-cta :form-submission="$formSubmission" />

        <x-push.opt-in-card context="post-published" class="mx-auto my-4 max-w-2xl" />

        <x-community.join-groups :form-submission="$formSubmission" />
    </x-slot:afterCta>

    @if(in_array($formSubmission->type, [\App\Utils\Enums\FormType::LOST_DOG->value, \App\Utils\Enums\FormType::LOST_CAT->value]))
        @include('submissions.complete._instructions-lost')
        <x-matching-showcase-link class="mx-auto my-6 block max-w-2xl rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-center text-sm font-semibold text-indigo-800 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-200">
            Mirá cómo vamos a buscar a tu mascota: un caso real, filtro por filtro →
        </x-matching-showcase-link>
    @endif

    @if(in_array($formSubmission->type, [\App\Utils\Enums\FormType::FOUND_DOG->value, \App\Utils\Enums\FormType::FOUND_CAT->value]))
        @include('submissions.complete._instructions-found')
        <x-store.calcos-offer context="encontrado" class="mx-auto my-6 max-w-2xl" />
    @endif

    @if(in_array($formSubmission->type, [\App\Utils\Enums\FormType::SEEN_DOG->value, \App\Utils\Enums\FormType::SEEN_CAT->value, \App\Utils\Enums\FormType::SEEN_PET->value]))
        @include('submissions.complete._instructions-seen')
    @endif

    <x-donate-cta />

    <x-slot:footer>
        <x-widgets.whatsapp-channel heading="Canal de Encontrados y Avistados" text="Ver en WhatsApp" />

        @auth
            @if($whatsAppLink ?? false)
                <a href="{{ $whatsAppLink }}"
                   class="dui-btn dui-btn-block h-auto min-h-0 gap-3 rounded-2xl border-0 bg-emerald-500 py-5 text-xl uppercase text-white hover:bg-emerald-600">
                    Ayuda x WhatsApp
                    <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
                    </svg>
                </a>
            @endif
        @endauth
    </x-slot:footer>

</x-submission.result>

@endsection
