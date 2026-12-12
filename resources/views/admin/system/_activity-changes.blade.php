@if (is_array($changes ?? null) && count($changes))
    <ul class="mt-1 space-y-0.5 text-xs text-gray-500">
        @foreach ($changes as $field => $change)
            <li>
                <span class="font-semibold text-gray-700">{{ $field }}:</span>
                <span class="line-through">{{ $change['old'] ?? '—' }}</span>
                <span aria-hidden="true">→</span>
                <span class="text-gray-700">{{ $change['new'] ?? '—' }}</span>
            </li>
        @endforeach
    </ul>
@endif
