<div {{ $attributes->merge(['class' => 'rounded-2xl border border-green-200 bg-green-50 p-6 text-sm text-green-800']) }}>
    <p>
        Si te interesa sumarte a una Red Local, escribinos y contanos en qué zona querés colaborar.
        @auth
            @if (config('biz.whatsapp_support_phone'))
                También podés escribirnos por
                <a href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}" class="font-semibold underline">WhatsApp</a>.
            @endif
        @endauth
    </p>
</div>
