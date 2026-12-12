<div class="flex space-x-1">
  @if($coatColor1 ?? null)
  <div class="w-12 h-12 border border-1 border-gray-300 rounded-full" style="background-color: {{ $coatColor1 }}"></div>
  @endif
  @if($coatColor2 ?? null)
  <div class="w-12 h-12 border border-1 border-gray-300 rounded-full" style="background-color: {{ $coatColor2 }}"></div>
  @endif
  @if($coatColor3 ?? null)
  <div class="w-12 h-12 border border-1 border-gray-300 rounded-full" style="background-color: {{ $coatColor3 }}"></div>
  @endif
</div>
