@props(['target', 'colors', 'colorLabels' => [], 'default', 'nullable' => false])

<div class="dark:bg-white dark:text-gray-800 bg-white text-gray-800 p-4">
  <div {{ $attributes->merge(['class' => 'space-y-4']) }} id="color-picker-{{ $target }}">
      <span>{{ $attributes['label'] ?? 'Color Picker' }}</span>
      <div class="hidden colorPicker"></div>
      <div class="selectedColor w-full h-16 rounded-lg border-4 border-black" id="selectedColor-{{ $target }}"></div>
      <div class="swatchGrid grid gap-4" id="swatch-grid-{{ $target }}">
          @if($nullable)
          <div class="swatch-item flex items-center gap-2">
              <div
                  class="swatch w-7 h-7 md:w-8 md:h-8 lg:w-10 lg:h-10 rounded cursor-pointer border border-1 border-gray-200 no-color"
                  data-color="null"
                  title="Sin Color">
              </div>
              <span class="text-sm md:text-base lg:text-sm">Sin Color</span>
          </div>
          @endif
          @foreach($colors as $color)
          <div class="swatch-item flex items-center gap-2">
              <div
                  class="swatch w-7 h-7 md:w-8 md:h-8 lg:w-10 lg:h-10 rounded cursor-pointer border border-1 border-gray-200"
                  data-color="{{ $color }}"
                  style="background-color: {{ $color }};"
                  title="{{ $colorLabels[$color] ?? '' }}"
              ></div>
              <span class="text-sm md:text-base lg:text-sm">{{ $colorLabels[$color] ?? '' }}</span>
          </div>
          @endforeach
      </div>
      <input type="hidden" id="{{ $target }}" name="{{ $target }}" value="{{ old($target, $default ?? ($nullable ? 'null' : '#00ff00')) }}">
  </div>
</div>

@once
  @push('head')
  <style @cspNonce>
  .swatchGrid {
    display: grid;
    grid-template-columns: repeat(2, 1fr); /* Default: 2 columns */
    gap: 10px;
  }

  @media (min-width: 768px) {
    .swatchGrid {
      grid-template-columns: repeat(3, 1fr); /* 3 columns on medium and larger screens */
    }
  }

  .swatch-item {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .swatch {
    border-radius: 4px;
    cursor: pointer;
    position: relative;
    flex-shrink: 0;
  }

  .swatch.selected {
    border: 4px solid gray;
  }

  .selectedColor {
      width: 100%;
      height: 64px;
      border-radius: 10px;
      border: 6px solid black;
      margin: 10px 0;
  }

  .swatch.no-color {
      background: repeating-linear-gradient(
          45deg,
          #ffffff,
          #ffffff 10px,
          #f0f0f0 10px,
          #f0f0f0 20px
      );
      position: relative;
  }

  .swatch.no-color::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: transparent;
      z-index: 1;
  }
  </style>
  @endpush
@endonce

@push('scripts')
<script @cspNonce>
    document.addEventListener('DOMContentLoaded', function () {
        var colorPicker = new iro.ColorPicker(".colorPicker", {
          width: 280,
          color: '{{ $default ?? ($nullable ? "transparent" : "#00ff00") }}',
          borderWidth: 2,
          borderColor: "#fff",
        });

        var swatchGrid = document.getElementById('swatch-grid-{{ $target }}');
        var swatches = swatchGrid.querySelectorAll('.swatch');

        swatchGrid.addEventListener('click', function(e) {
          var clickTarget = e.target;
          var swatch = clickTarget.closest('.swatch');

          if (swatch && swatch.dataset.color) {
            // Remove "selected" class from all swatches
            swatches.forEach(function(s) {
              s.classList.remove('selected');
            });

            // Add "selected" class to the clicked swatch
            swatch.classList.add('selected');

            var color = swatch.dataset.color;
            var label = swatch.getAttribute('title') || 'No label';

            if (color === 'null') {
              document.getElementById('{{ $target }}').value = '';
              document.getElementById('selectedColor-{{ $target }}').style.backgroundColor = '#ffffff';
              document.getElementById('selectedColor-{{ $target }}').style.border = '4px solid #ff0000';
            } else {
              colorPicker.color.set(color);
              document.getElementById('selectedColor-{{ $target }}').style.border = '4px solid black';
            }
          }
        });

        var target = document.getElementById("{{ $target }}");
        var selectedColorTarget = document.getElementById("selectedColor-{{ $target }}");
        colorPicker.on(["color:init", "color:change"], function(color){
          if (color.hexString === 'transparent') {
            target.value = '';
            selectedColorTarget.style.backgroundColor = '#ffffff';
          } else {
            target.value = color.hexString;
            selectedColorTarget.style.backgroundColor = color.hexString;
          }

          target.dispatchEvent(new Event('change'));
        });
    });
</script>
@endpush
