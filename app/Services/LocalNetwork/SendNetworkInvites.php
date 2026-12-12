<?php

namespace App\Services\LocalNetwork;

use App\Mail\LocalNetworkInviteEmail;
use App\Models\LocalNetwork;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use App\Utils\Enums\LocalNetworkInviteStatus;

class SendNetworkInvites
{
    public function __construct(private InviteEligibility $eligibility) {}

    /**
     * Create and send invites for the given user ids and/or raw emails.
     *
     * @param  array<int, int|string>  $userIds
     * @param  array<int, string>  $emails
     * @return int Number of invites created and sent.
     */
    public function handle(LocalNetwork $network, array $userIds, array $emails, User $invitedBy): int
    {
        $recipients = collect();

        User::query()->whereIn('id', $userIds)->get()->each(function (User $user) use ($recipients): void {
            $recipients->put(strtolower($user->email), [
                'email' => $user->email,
                'name' => $user->name,
                'user_id' => $user->id,
            ]);
        });

        foreach ($emails as $email) {
            $key = strtolower($email);

            if ($recipients->has($key)) {
                continue;
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$key])->first();

            $recipients->put($key, [
                'email' => $email,
                'name' => $user?->name,
                'user_id' => $user?->id,
            ]);
        }

        $sent = 0;

        foreach ($recipients as $recipient) {
            if (! $this->eligibility->canInvite($network, $recipient['email'], $recipient['user_id'])) {
                continue;
            }

            $invite = $network->invites()->create([
                'email' => $recipient['email'],
                'name' => $recipient['name'],
                'user_id' => $recipient['user_id'],
                'status' => LocalNetworkInviteStatus::Pending,
                'invited_by' => $invitedBy->id,
                'sent_at' => now(),
                'expires_at' => now()->addDays((int) config('biz.local_network.invite_expiry_days')),
            ]);

            OutboundMail::send(new LocalNetworkInviteEmail($invite));

            $sent++;
        }

        return $sent;
    }
}
