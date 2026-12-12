{{-- The public flag lives on the hero photo; the offer's details are private to the team. --}}
@can('manage posts')
    @if($pet->lostPet?->offersReward() && ($pet->lostPet->rewardDisplayAmount() || $pet->lostPet->reward_text))
        <section id="recompensa" class="post-card dui-card border border-base-300 bg-base-100 p-4 text-sm">
            <p class="text-xs font-semibold uppercase tracking-wide opacity-60">Recompensa · sólo equipo</p>
            @if($pet->lostPet->rewardDisplayAmount())
                <p class="mt-1 text-2xl font-extrabold tracking-tight">{{ $pet->lostPet->rewardDisplayAmount() }}</p>
            @endif
            @if($pet->lostPet->reward_text)
                <p class="mt-1 whitespace-pre-line leading-relaxed">{{ $pet->lostPet->reward_text }}</p>
            @endif
        </section>
    @endif
@endcan
