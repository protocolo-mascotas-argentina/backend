<div {{ $attributes->merge(['class' => 'rounded-lg border border-base-300 bg-base-100 p-5']) }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-lg font-bold">Listas de revisión</h3>
            <p class="mt-1 text-sm text-base-content/70">Las listas que incluyen a {{ $pet->reference() }}.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-review-lists.quick-create :pet="$pet" />
            <a href="{{ route('admin.review-lists.create', ['mascota' => $pet->reference()]) }}" class="dui-btn dui-btn-sm dui-btn-outline">
                Nueva lista para {{ $pet->reference() }}
            </a>
        </div>
    </div>

    @if ($reviewLists->isNotEmpty())
        <ul class="mt-4 flex flex-col divide-y divide-base-300">
            @foreach ($reviewLists as $reviewList)
                <li class="flex items-center justify-between gap-2 py-2 text-sm">
                    <a href="{{ route('admin.review-lists.show', $reviewList) }}" class="dui-link min-w-0 truncate">
                        <span class="font-mono text-xs">{{ $reviewList->reference() }}</span> {{ $reviewList->title }}
                    </a>
                    <span class="dui-badge dui-badge-sm {{ $reviewList->statusBadgeClass() }}">{{ $reviewList->statusLabel() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
