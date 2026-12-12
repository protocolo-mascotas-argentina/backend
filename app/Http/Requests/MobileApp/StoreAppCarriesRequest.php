<?php

namespace App\Http\Requests\MobileApp;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Carry receipts and meeting receipts a phone hands over, in base64url. Each
 * record carries its own signatures, so the request itself carries no key.
 */
class StoreAppCarriesRequest extends FormRequest
{
    public const int MAX_CARRIES = 200;

    public const int MAX_MEETINGS = 200;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'carries' => ['present', 'array', 'max:'.self::MAX_CARRIES],
            'carries.*.t' => ['required', 'string', 'max:400', 'regex:/^[A-Za-z0-9_-]+$/'],
            'carries.*.g' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
            'carries.*.r' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
            'meetings' => ['sometimes', 'array', 'max:'.self::MAX_MEETINGS],
            'meetings.*.t' => ['required', 'string', 'max:240', 'regex:/^[A-Za-z0-9_-]+$/'],
            'meetings.*.s' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
        ];
    }
}
