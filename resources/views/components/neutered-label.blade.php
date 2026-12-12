@switch($neutered)
@case(\App\Utils\Enums\Neutered::YES->value)
<div class="text-green-500 bg-green-100 font-bold text-2xl py-4 text-center rounded-2xl">
    {{ $label }}
</div>
@break
@case(\App\Utils\Enums\Neutered::NO->value)
<div class="text-yellow-500 bg-yellow-100 font-bold text-2xl py-4 text-center rounded-2xl">
    {{ $label }}
</div>
@break
@case(\App\Utils\Enums\Neutered::UNDETERMINED->value)
<div class="text-orange-500 bg-orange-100 font-bold text-2xl py-4 text-center rounded-2xl">
    {{ $label }}
</div>
@break
@default
<div class="text-gray-500 bg-gray-100 font-bold text-2xl py-4 text-center rounded-2xl">
    {{ $label }}
</div>
@break
@endswitch
