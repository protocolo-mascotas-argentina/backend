<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;

class BlockSuppressedRecipients
{
    /**
     * Cancel the message when any recipient is on the suppression list.
     */
    public function handle(MessageSending $event): bool
    {
        $suppressed = $this->suppressedAddresses();

        if ($suppressed === []) {
            return true;
        }

        $message = $event->message;

        $recipients = array_merge(
            $message->getTo(),
            $message->getCc(),
            $message->getBcc()
        );

        $blocked = array_values(array_filter(
            array_map(fn (Address $address): string => mb_strtolower($address->getAddress()), $recipients),
            fn (string $address): bool => in_array($address, $suppressed, true)
        ));

        if ($blocked === []) {
            return true;
        }

        Log::info('Email sending skipped: suppressed recipient.', [
            'blocked' => $blocked,
            'subject' => $message->getSubject(),
        ]);

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function suppressedAddresses(): array
    {
        $configured = config('mail.blocked_recipients', []);

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        return array_values(array_filter(array_map(
            fn (string $address): string => mb_strtolower(trim($address)),
            (array) $configured
        )));
    }
}
