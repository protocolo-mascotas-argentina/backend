@if (($gathering->instagram_accepted_count ?? 0) > 0)
    <p class="text-xs font-medium text-pink-700 dark:text-pink-300" data-instagram-mark>
        📸 Difunde en el Instagram de Misión Mascota · {{ $gathering->instagram_accepted_count }} {{ $gathering->instagram_accepted_count === 1 ? 'caso compartido' : 'casos compartidos' }}
    </p>
@endif
