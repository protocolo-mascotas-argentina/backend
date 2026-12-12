@if($lastHeartbeatAt)
<div class="flex flex-col">
    <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium {{ $badgeClasses }}">
        {{ $days === 0 ? 'Hoy' : "hace {$days} días" }}
    </span>
    <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">
        {{ $lastHeartbeatAt->format('d/m/Y H:i') }}
    </span>
</div>
@else
<span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-800 px-2 py-1 text-xs font-medium text-gray-600 dark:text-gray-400">
    Sin señal
</span>
@endif
