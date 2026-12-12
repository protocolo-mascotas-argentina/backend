<?php

namespace App\Http\Requests;

use App\Services\Ownership\PostOwnershipTerms;
use App\Services\Ownership\PostOwnershipTransfer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The team handing a pet post to another account. Whether the account may
 * receive it is decided by {@see PostOwnershipTransfer}.
 */
class TransferPostOwnershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('transfer post ownership') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient' => ['required', 'string', 'max:190'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'keep_previous_holder' => ['boolean'],
            'use_recipient_contact' => ['boolean'],
            'ignore_lost_post_limit' => ['boolean'],
            'transfer_now' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipient.required' => 'Escribí el email o el número de la cuenta que recibe el aviso.',
            'recipient.max' => 'Ese dato es demasiado largo.',
            'reason.required' => 'Contá por qué se traspasa el aviso.',
            'reason.min' => 'Contá un poco más por qué se traspasa el aviso.',
            'reason.max' => 'El motivo es demasiado largo.',
        ];
    }

    public function terms(): PostOwnershipTerms
    {
        return new PostOwnershipTerms(
            reason: $this->string('reason')->trim()->toString(),
            keepPreviousHolder: $this->boolean('keep_previous_holder'),
            useRecipientContact: $this->boolean('use_recipient_contact'),
            ignoreLostPostLimit: $this->boolean('ignore_lost_post_limit'),
        );
    }

    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#traspaso-equipo';
    }
}
