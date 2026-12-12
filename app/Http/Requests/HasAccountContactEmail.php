<?php

namespace App\Http\Requests;

/**
 * Publishing a case needs a verified account, so the account email is already
 * a known way to reach the family: the form only asks for another one when
 * the person wants to be written somewhere else.
 */
trait HasAccountContactEmail
{
    protected function prepareForValidation(): void
    {
        $accountEmail = $this->user()?->email;

        if (blank($accountEmail) || filled($this->input('contact_email'))) {
            return;
        }

        $this->merge([
            'contact_email' => $accountEmail,
            'contact_email_confirmation' => $accountEmail,
        ]);
    }
}
