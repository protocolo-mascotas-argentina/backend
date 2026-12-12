<?php

namespace App\Http\Requests\MobileApp;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Knocks a phone hands to the relay: each its signed tuple and signature, in
 * base64url. Each is self-signed, so the request itself carries no key.
 */
class StoreRelayKnocksRequest extends FormRequest
{
    public const int MAX_PER_REQUEST = 20;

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
            'knocks' => ['required', 'array', 'min:1', 'max:'.self::MAX_PER_REQUEST],
            'knocks.*.t' => ['required', 'string', 'max:2048', 'regex:/^[A-Za-z0-9_-]+$/'],
            'knocks.*.s' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{86}$/'],
        ];
    }
}
