{{-- resources/views/components/tag-list.blade.php --}}
<div class="flex flex-wrap gap-2">
    @foreach ($tags as $tag)
        <span class="inline-flex items-center rounded-full bg-indigo-100 px-5 py-2 text-xl font-medium text-gray-600">
            {{ $tag }}
        </span>
    @endforeach
</div>
