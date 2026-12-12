<?php

namespace App\Notifications;

use App\Jobs\Concerns\ThrottledByEmailBudget;
use App\Models\NewsletterSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Double opt-in email. Until the recipient clicks the link nothing is sent to
 * MailerLite, so the address is never added to a list it did not confirm.
 */
class ConfirmNewsletterSubscription extends Notification implements ShouldQueue
{
    use Queueable, ThrottledByEmailBudget;

    public function __construct(public readonly NewsletterSubscription $subscription) {}

    /**
     * Rides the same connection as every other outbound email, so the mail
     * worker picks it up. The recipient is waiting on the link.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['mail' => (string) config('biz.email.connection')];
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return ['mail' => (string) config('biz.email.priority_queue')];
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirmá tu suscripción: '.$this->subscription->audience->label())
            ->view('emails.newsletter-confirm', [
                'subscription' => $this->subscription,
                'audience' => $this->subscription->audience,
                'confirmationUrl' => $this->subscription->confirmationUrl(),
                'expiresInDays' => NewsletterSubscription::CONFIRMATION_TTL_DAYS,
                'recipientName' => $notifiable->name,
            ]);
    }
}
