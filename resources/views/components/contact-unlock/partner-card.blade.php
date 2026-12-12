<div {{ $attributes->merge(['class' => 'rounded-xl border border-info/40 bg-info/5 p-4']) }} data-contact-unlock="partner">
    <p class="font-semibold">Tu búsqueda coincide con este caso</p>
    <p class="mt-1 text-sm text-base-content/70">
        Quien encontró a esta mascota lo publicó en {{ $partnerCase->partner->name }}.
        Para hablar con esa persona, seguí el caso en esa plataforma.
    </p>
    <a href="{{ $partnerCase->origin_url }}" target="_blank" rel="noopener nofollow" class="dui-btn dui-btn-info dui-btn-sm mt-3">
        Ver el caso en {{ $partnerCase->partner->name }}
    </a>
</div>
