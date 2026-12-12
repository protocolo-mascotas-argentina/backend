<?php

namespace App\Http\Controllers;

use App\Actions\ChangeAccountEmail;
use App\Enums\NotificationType;
use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateUsernameRequest;
use App\Mail\AccountDeletedEmail;
use App\Notifications\AccountDeletedTelegram;
use App\Services\AccountDeletion\DeleteAccountService;
use App\Services\Mail\OutboundMail;
use App\Services\Notifications\NotificationPreferences;
use App\Services\Push\PushGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, NotificationPreferences $preferences, PushGate $push): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'notificationTypes' => $this->notificationTypesFor($request),
            'notificationPreferences' => $preferences->for($request->user()),
            'pushOffered' => $push->isAvailableFor($request->user()),
        ]);
    }

    /**
     * Staff-only types stay out of the panel for the rest of the community.
     *
     * @return array<int, NotificationType>
     */
    private function notificationTypesFor(Request $request): array
    {
        return array_values(array_filter(
            NotificationType::cases(),
            function (NotificationType $type) use ($request): bool {
                $permission = $type->staffPermission();

                return $permission === null || $request->user()->can($permission);
            },
        ));
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, ChangeAccountEmail $changeAccountEmail): RedirectResponse
    {
        $user = $request->user();
        $email = $request->validated('email');

        $user->fill(['name' => $request->validated('name')]);

        if ($email !== $user->email) {
            $changeAccountEmail->execute($user, $email);
        } else {
            $user->save();
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Update the user's username.
     */
    public function updateUsername(UpdateUsernameRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldUsername = $user->username;
        $newUsername = $request->validated()['username'];

        $user->username = $newUsername;
        $user->username_changed_at = now();
        $user->save();

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->withProperties([
                'old_username' => $oldUsername,
                'new_username' => $newUsername,
            ])
            ->log('Usuario cambió su nombre de usuario');

        return Redirect::route('profile.edit')->with('status', 'username-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(DeleteAccountRequest $request, DeleteAccountService $service): RedirectResponse
    {
        $user = $request->user();
        $reason = $request->validated()['reason'];

        $recipientEmail = $user->email;
        $recipientName = $user->name;

        // Logout BEFORE deletion. Auth::logout cycles remember_token by saving the user.
        // If we delete first, the post-delete save would re-insert the row.
        $user->setRememberToken(null);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $summary = $service->execute($user, $reason);

        activity()
            ->causedBy($user)
            ->withProperties([
                'reason' => $reason,
                'outcome' => $summary['outcome'],
                'contacts_anonymized' => $summary['contacts_anonymized'],
                'lost_pets_detached' => $summary['lost_pets_detached'],
                'found_pets_detached' => $summary['found_pets_detached'],
                'seen_pets_detached' => $summary['seen_pets_detached'],
                'deleted_email' => $summary['deleted_email'],
                'deleted_name' => $summary['deleted_name'],
            ])
            ->log('Usuario eliminó su cuenta');

        try {
            OutboundMail::send(new AccountDeletedEmail(
                recipientEmail: $recipientEmail,
                recipientName: $recipientName,
                reason: $reason,
                outcome: $summary['outcome'],
            ), $recipientEmail);
        } catch (\Throwable $e) {
            Log::error('Failed to send account deleted email.', [
                'user_id' => $summary['user_id'],
                'error' => $e->getMessage(),
            ]);
        }

        if (config('services.telegram-bot-api.chat_id')) {
            try {
                Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                    ->notify(new AccountDeletedTelegram($summary));
            } catch (\Throwable $e) {
                Log::error('Failed to send account deleted telegram notification.', [
                    'user_id' => $summary['user_id'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return Redirect::to('/')->with('status', 'account-deleted');
    }
}
