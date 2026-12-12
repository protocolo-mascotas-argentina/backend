@props(['species'])

@if ($species === \App\Utils\Enums\Species::DOG)
    <span class="dui-badge dui-badge-sm dui-badge-outline">🐶 Perros</span>
@elseif ($species === \App\Utils\Enums\Species::CAT)
    <span class="dui-badge dui-badge-sm dui-badge-outline">🐱 Gatos</span>
@else
    <span class="dui-badge dui-badge-sm dui-badge-outline">🐶🐱 Ambas</span>
@endif
