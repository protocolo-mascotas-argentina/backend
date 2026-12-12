@if($tailLength === 0)
<div>Sin Cola (Cortada)</div>
@elseif($tailLength === 1)
<div>Con Cola (Natural)</div>
@elseif(is_null($tailLength))
<div>S/D</div>
@endif
