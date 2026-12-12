@props(['title' => 'Reglas básicas de una Red Local'])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-amber-200 bg-amber-50 p-6']) }}>
    <h2 class="text-xl font-bold text-amber-950">{{ $title }}</h2>
    <p class="mt-2 text-sm text-amber-900">
        Las Redes Locales existen para ayudar mejor. Por eso se mantienen chicas, activas y cuidadas.
    </p>

    <div class="mt-5 rounded-xl bg-white/80 p-5">
        <ul class="list-disc list-inside space-y-2 text-sm text-amber-900">
            <li>Son grupos temporales, no permanentes.</li>
            <li>Necesitan personas activas y un propósito real para seguir funcionando.</li>
            <li>Si la red deja de moverse, puede pausarse o cerrarse.</li>
            <li>Si crece demasiado, puede dividirse en redes más chicas por zona.</li>
            <li>Si hay conflictos, maltrato o problemas de seguridad, Misión Mascota puede frenarla de inmediato.</li>
            <li>Tu participación siempre es voluntaria y podés dejar de participar.</li>
        </ul>
    </div>

    <p class="mt-4 text-sm text-amber-900">
        En resumen: una Red Local sigue activa mientras sea útil, respetuosa y segura para quienes participan.
    </p>
</div>
