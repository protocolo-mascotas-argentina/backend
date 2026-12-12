<?php

namespace App\Services\Outreach;

use App\Mail\OutreachPlanEmail;
use App\Models\OutreachPlan;
use App\Models\User;
use App\Services\Mail\OutboundMail;

/**
 * Mails the plan to the family. Returns the address used, or null when the case
 * has no reachable email on file.
 */
class SendOutreachPlanEmail
{
    public function __construct(private ResolveOutreachRecipient $resolver) {}

    public function handle(OutreachPlan $plan, ?User $moderator = null): ?string
    {
        $recipient = $this->resolver->handle($plan);

        if ($recipient === null) {
            return null;
        }

        OutboundMail::send(new OutreachPlanEmail($plan, $recipient['email'], $recipient['name']));

        $plan->update([
            'notified_email' => $recipient['email'],
            'notified_at' => now(),
            'notified_by' => $moderator?->id,
        ]);

        activity()
            ->performedOn($plan)
            ->causedBy($moderator)
            ->log('envió la lista de grupos para difundir al responsable del caso');

        return $recipient['email'];
    }
}
