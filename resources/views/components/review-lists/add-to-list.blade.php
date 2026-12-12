<form method="POST" action="{{ route('admin.review-lists.entries.store') }}"
      x-data="{ target: @js($reviewLists->first()?->ulid ?? 'nueva') }"
      {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @csrf
    <input type="hidden" name="pair" value="{{ $pair->reference() }}">
    <select name="review_list" x-model="target" class="dui-select dui-select-bordered dui-select-sm max-w-xs">
        @foreach ($reviewLists as $reviewList)
            <option value="{{ $reviewList->ulid }}">{{ $reviewList->reference() }} · {{ str($reviewList->title)->limit(40) }}</option>
        @endforeach
        <option value="nueva">+ Nueva lista…</option>
    </select>
    <input type="text" name="title" x-show="target === 'nueva'" x-cloak maxlength="160" placeholder="Título de la lista"
           class="dui-input dui-input-bordered dui-input-sm" :required="target === 'nueva'">
    <button type="submit" class="dui-btn dui-btn-sm dui-btn-outline">Agregar a lista</button>
</form>
