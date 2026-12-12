<?php

namespace App\Http\Requests;

trait HasLocationRules
{
    protected function locationRules()
    {
        return [
            'location_state' => 'required|string',
            'location_city' => 'required|string',
            'location_zone' => 'required|string',
            'location_postal_code' => 'nullable|string|between:4,8',
            'location_street' => 'nullable|string',
            'location_number' => 'nullable|required_with:location_street|integer',
            'location_extra' => 'nullable|string',
        ];
    }
}
