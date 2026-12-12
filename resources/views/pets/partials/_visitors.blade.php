{{-- Members who opened this pet's profile since the post went up (PostVisitors). Private profiles show as initials. --}}
@if ($visitors['total'] > 0)
    <div class="flex flex-wrap items-center gap-3 {{ $class ?? '' }}" data-profile-visitors>
        <x-avatar-stack :faces="$visitors['faces']" :total="$visitors['total']" :size="28" :mask-private="true" />
        <span class="text-sm opacity-70">
            {{ trans_choice('{1} 1 miembro visitó esta publicación desde que se publicó|[2,*] :count miembros visitaron esta publicación desde que se publicó', $visitors['total']) }}
        </span>
    </div>
@endif
