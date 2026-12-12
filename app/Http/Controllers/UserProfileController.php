<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserProfileRequest;
use App\Models\NewsletterSubscription;
use App\Services\Newsletter\NewsletterSubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserProfileController extends Controller
{
    public function __construct(private readonly NewsletterSubscriptionService $newsletterSubscriptions) {}

    public function edit(): View
    {
        $user = Auth::user();

        // Create default profile if not exists
        $profile = $user->profile ?? $user->profile()->create([
            'name' => $user->name ?? '',
            'lastname' => '',
            'bio' => '',
            'role' => '',
            'is_verified' => false,
            'reputation' => 0,
            'location' => '',
            'social_links' => [],
            'is_public' => true,
            'joined_at' => now(),
        ]);

        $preferences = $this->newsletterSubscriptions->preferencesFor($user);

        return view('user-profile.edit', [
            'profile' => $profile,
            'intakeAnswered' => (bool) $user->intake?->isAnswered(),
            'newsletterAudiences' => $this->newsletterSubscriptions->audiencesFor($user),
            'newsletterPreferences' => $preferences,
            'newsletterSelected' => $preferences
                ->filter(fn (NewsletterSubscription $subscription): bool => $subscription->isSubscribed() || $subscription->isAwaitingConfirmation())
                ->keys()
                ->all(),
            'newsletterConsentText' => (string) config('services.mailerlite.consent_text'),
        ]);
    }

    public function update(UpdateUserProfileRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->profile;

        // Update basic fields
        $data = $request->validated();

        // Normalize social_links (optional if using separate inputs per link)
        if ($request->has('social_links') && is_array($request->input('social_links'))) {
            $data['social_links'] = array_filter($request->input('social_links'));
        }

        $profile->update($data);

        // Handle avatar
        if ($request->hasFile('avatar')) {
            $profile->clearMediaCollection('avatar');
            $profile
                ->addMediaFromRequest('avatar')
                ->toMediaCollection('avatar');
        }

        activity()
            ->causedBy($user)
            ->performedOn($profile)
            ->withProperties([
                'type' => 'info',
            ])
            ->log('editó su su bio');

        return redirect()->route('dashboard')->with('success', 'Perfil guardado.');
    }
}
