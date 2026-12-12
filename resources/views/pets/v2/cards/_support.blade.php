<section id="apoyar" data-nav="Apoyar" class="post-card dui-card gap-3 border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading
        title="Apoyá esta búsqueda"
        subtitle="Tu apoyo solidario le da más visibilidad al caso." />
    <x-pet.support-widget
        :postType="$postType"
        :postId="$postModel->id"
        :supportsCount="$postModel->supports_count ?? 0"
        :isSupported="auth()->check() && $postModel->isSupportedBy(auth()->user())"
        :supporterFaces="$supporterFaces ?? collect()" />
</section>
