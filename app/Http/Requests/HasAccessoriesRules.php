<?php

namespace App\Http\Requests;

trait HasAccessoriesRules
{
    /**
     * @param  bool  $required  Whether the collar answer itself is mandatory.
     *                          The chapita is only ever demanded alongside a
     *                          collar: with no collar there is nothing to hang
     *                          a tag from, so the form does not ask.
     * @return array<string, string>
     */
    protected function accessoriesRules(bool $required = false): array
    {
        return [
            'collar' => ($required ? 'required' : 'nullable').'|string|in:Y,N,U',
            'collar_color' => 'nullable|string|required_if:collar,Y',
            'collar_description' => 'nullable|string|required_if:collar,Y',
            'idtag' => ($required ? 'required_if:collar,Y|nullable' : 'nullable').'|string|in:Y,N,U',
            'idtag_description' => 'nullable|string|required_if:idtag,Y',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function accessoriesMessages(): array
    {
        return [
            'collar.required' => 'Contanos si llevaba collar. Si no sabés, elegí "No sé".',
            'collar_color.required_if' => 'Elegí el color del collar.',
            'collar_description.required_if' => 'Describí el collar (material, tachas, hebilla...).',
            'idtag.required_if' => 'Contanos si el collar tenía chapita identificatoria.',
            'idtag_description.required_if' => 'Escribí los datos que figuran en la chapita.',
        ];
    }
}
