<?php

namespace App\Utils\WhatsApp;

class WhatsAppLinkGenerator
{
    /**
     * Generate a WhatsApp link with a phone number and optional text.
     *
     * @param  string  $phoneNumber  The phone number in international format (without + or spaces).
     * @param  string|null  $text  Optional text to pre-fill in the WhatsApp message.
     * @return string The generated WhatsApp link.
     */
    public function generateLink(string $phoneNumber, ?string $text = null): string
    {
        // Base URL for WhatsApp
        $baseUrl = 'https://wa.me/';

        // Ensure the phone number is properly formatted
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber); // Remove non-numeric characters

        // URL encode the text if provided
        $encodedText = $text ? '?text='.urlencode($text) : '';

        // Return the full WhatsApp link
        return $baseUrl.$phoneNumber.$encodedText;
    }
}
