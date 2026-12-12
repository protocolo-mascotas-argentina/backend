<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @foreach ($articles as $article)
        <x-press-pill :article="$article" />
    @endforeach
</div>
