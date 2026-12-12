@props(['member', 'showDetails' => false])

<div @class([
    'dui-card relative border border-base-300 bg-base-100 shadow-sm transition',
    'hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md' => (bool) $member->profileUrl,
])>
    @if ($member->profileUrl)
        <a href="{{ $member->profileUrl }}"
           class="absolute inset-0 z-10 rounded-[inherit]"
           aria-label="Ver perfil de {{ '@'.$member->username }}"></a>
    @endif

    <div class="dui-card-body items-center gap-2 p-6 text-center">
        <div @class(['dui-avatar', 'dui-online' => $member->isOnline])>
            <div class="h-28 w-28 rounded-full ring ring-base-200 ring-offset-2 ring-offset-base-100">
                <img src="{{ $member->avatar }}"
                     alt="Avatar de {{ '@'.$member->username }}"
                     loading="lazy"
                     class="h-full w-full object-cover">
            </div>
        </div>

        <h2 class="mt-2 flex items-center gap-1.5 text-lg font-semibold">
            {{ '@'.$member->username }}
            <x-reputation.badge :level="$member->reputation" class="z-20" />
        </h2>

        @if ($showDetails)
            @if ($member->name)
                <p class="text-sm text-base-content/70">{{ $member->name }}</p>
            @endif

            @if ($member->role)
                <div class="dui-badge dui-badge-ghost dui-badge-sm">{{ $member->role }}</div>
            @endif

            @if ($member->location)
                <p class="text-sm text-base-content/50">📍 {{ $member->location }}</p>
            @endif
        @else
            <p class="text-xs text-base-content/40">Perfil visible para miembros</p>
        @endif
    </div>
</div>
