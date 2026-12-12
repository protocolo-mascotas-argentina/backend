<?php

namespace App\Services\Outreach;

use App\Models\OutreachPlan;
use App\Services\Posts\ResolvePostRecipient;

/**
 * Where the plan email goes: the account behind the post if there is one, and
 * the contact loaded on the form otherwise.
 *
 * @phpstan-type Recipient array{email: string, name: string}
 */
class ResolveOutreachRecipient
{
    public function __construct(private ResolvePostRecipient $resolver) {}

    /**
     * @return Recipient|null
     */
    public function handle(OutreachPlan $plan): ?array
    {
        $recipient = $this->resolver->handle($plan->pet?->getCasePost());

        if ($recipient === null) {
            return null;
        }

        return ['email' => $recipient['email'], 'name' => $recipient['name']];
    }
}
