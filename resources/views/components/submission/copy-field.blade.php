@props([
    'label',
    'value',
])

<div {{ $attributes->merge(['class' => 'dui-card bg-base-100 px-4 py-3']) }}
     x-data="{ copied: false, copy() {
         const done = () => { this.copied = true; setTimeout(() => { this.copied = false; }, 2000); };
         if (navigator.clipboard) { navigator.clipboard.writeText($el.dataset.value).then(done).catch(() => {}); return; }
         const field = document.createElement('textarea');
         field.value = $el.dataset.value;
         document.body.appendChild(field);
         field.select();
         document.execCommand('copy');
         document.body.removeChild(field);
         done();
     } }"
     data-value="{{ $value }}">
    <button type="button" @click="copy()" class="flex w-full items-center justify-between gap-3 text-left">
        <span class="min-w-0">
            <span class="block text-xs font-medium uppercase tracking-wide text-base-content/60">{{ $label }}</span>
            <span class="block truncate font-mono text-sm text-base-content">{{ $value }}</span>
        </span>
        <svg x-show="!copied" class="h-5 w-5 shrink-0 text-base-content/50" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" /></svg>
        <svg x-show="copied" x-cloak class="h-5 w-5 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
    </button>
</div>
