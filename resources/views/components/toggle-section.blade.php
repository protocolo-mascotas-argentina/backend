<div class="toggle-section my-3" data-unique-id="{{ $uniqueId }}">
    <!-- Toggle Button -->
    <div class="toggle-btn text-center bg-gray-50 text-gray-800 p-2 border rounded border-dashed border-gray-300 cursor-pointer hover:bg-gray-100 transition text-xl font-bold">
        {{ $title }}
    </div>

    <!-- Toggle Content -->
    <div class="toggle-content hidden">
        {{ $slot }}
    </div>
</div>

@pushonce('scripts')
<script @cspNonce>
    document.addEventListener("DOMContentLoaded", () => {
        const toggleSections = document.querySelectorAll('.toggle-section');

        toggleSections.forEach(section => {
            const toggleBtn = section.querySelector('.toggle-btn');
            const toggleContent = section.querySelector('.toggle-content');

            toggleBtn.addEventListener('click', () => {
                toggleContent.classList.toggle('hidden');
                toggleBtn.classList.toggle('hidden');
            });
        });
    });
</script>
@endpushonce
