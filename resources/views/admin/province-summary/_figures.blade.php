<td class="text-right">
    @if ($strong)
        <span class="dui-badge dui-badge-primary dui-badge-sm">{{ number_format($figures['total']) }}</span>
    @else
        {{ number_format($figures['total']) }}
    @endif
</td>
<td class="whitespace-nowrap">{{ $figures['first_reported_at']?->format('d/m/Y') ?? '—' }}</td>
<td class="whitespace-nowrap">{{ $figures['latest_reported_at']?->format('d/m/Y') ?? '—' }}</td>
<td class="text-right">{{ number_format($figures['active']) }}</td>
<td class="text-right">{{ number_format($figures['reunited']) }}</td>
<td class="text-right">{{ number_format($figures['other']) }}</td>
