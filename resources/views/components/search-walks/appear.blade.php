@props(['from' => 0, 'to' => 0.9, 'dur' => 8, 'rise' => 0])
{{-- Fades its parent in at `from` and out at `to` (fractions of the loop), optionally rising `rise` px as it enters.
     keyTimes must never go backwards, or the browser drops the animation and the element just stays visible. --}}
<animate attributeName="opacity" dur="{{ $dur }}s" repeatCount="indefinite" calcMode="spline"
         keyTimes="0;{{ $from }};{{ round($from + 0.04, 3) }};{{ round(max($to, $from + 0.05), 3) }};{{ round(max($to, $from + 0.05) + 0.04, 3) }};1"
         keySplines="0 0 1 1;.4 0 .2 1;0 0 1 1;.4 0 .2 1;0 0 1 1"
         values="0;0;1;1;0;0"/>
@if ($rise)
    <animateTransform attributeName="transform" type="translate" additive="sum" dur="{{ $dur }}s" repeatCount="indefinite" calcMode="spline"
                      keyTimes="0;{{ $from }};{{ round($from + 0.06, 3) }};1"
                      keySplines="0 0 1 1;.2 .8 .3 1;0 0 1 1"
                      values="0 {{ $rise }};0 {{ $rise }};0 0;0 0"/>
@endif
