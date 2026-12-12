@if($canGeneratePoster ?? false)
<section id="cartel" data-nav="Crear cartel" class="post-card dui-card border border-base-300 bg-base-100 p-4">
    @include('pets.partials._poster-generator')
</section>
@endif
