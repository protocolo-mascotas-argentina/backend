@if ($visitors['total'] > 0)
    <div class="flex flex-wrap items-center gap-3 border-t border-base-300 px-4 py-3 sm:px-5" data-post-visitors>
        <x-avatar-stack :faces="$visitors['faces']" :total="$visitors['total']" :size="28" :mask-private="true" />
        <span class="text-sm text-base-content/70">
            {{ trans_choice('{1} 1 miembro visitó tu publicación|[2,*] :count miembros visitaron tu publicación', $visitors['total']) }}
        </span>
    </div>
@endif
