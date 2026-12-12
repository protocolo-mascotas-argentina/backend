<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Utils\SEO\SEOManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PublicProfileController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        // ...
    }

    public function show(string $username): View
    {
        $user = User::with([
            'profile',
            'lostPets',
            'foundPets',
            'seenPets',
        ])->where('username', $username)->firstOrFail();

        return $this->renderProfile($user);
    }

    public function showById(int $id)
    {
        $user = User::with([
            'profile',
            'lostPets',
            'foundPets',
            'seenPets',
        ])->findOrFail($id);

        // Redirect to canonical URL (username-based route)
        // This prevents duplicate content issues
        if ($user->username) {
            return redirect()->route('user.profile.public', ['username' => $user->username], 301);
        }

        return $this->renderProfile($user);
    }

    protected function renderProfile(User $user): View
    {
        if (auth()->guest() && ! $user?->profile?->is_public) {
            // Private profiles should not be indexed
            $this->seoManager->noIndex();

            return view('user-profile.profile_private');
        }

        if (! $user->profile) {
            return view('user-profile.empty', ['user' => $user]);
        }

        // Set SEO metadata for public user profiles
        $profileTitle = "{$user->name} - Perfil de Usuario | Misión Mascota";
        $profileDescription = $user->profile->bio
            ? substr($user->profile->bio, 0, 155)
            : "Perfil público de {$user->name} en Misión Mascota. Ayudando a reunir mascotas perdidas con sus familias.";

        $this->seoManager->apply($profileTitle, null, $profileDescription);

        $authUser = auth()->user();

        activity()
            ->causedBy($authUser)
            ->withProperties([
                'type' => 'info',
                'user_id' => $user->id,
            ])
            ->log('visitó la bio de usuario');

        $cacheKey = "user:{$user->id}:activity-stats";

        $activityStats = Cache::remember($cacheKey, 600, function () use ($user) {
            return [
                'form_submissions' => $user->formSubmissions()->count(),
                'lost_pets' => $user->lostPets()->count(),
                'found_pets' => $user->foundPets()->count(),
                'seen_pets' => $user->seenPets()->count(),
                'comments' => $user->commentsAuthored()->count(),
                'total_publications' => $user->lostPets()->count()
                    + $user->foundPets()->count()
                    + $user->seenPets()->count(),
                'activity_score' => $user->formSubmissions()->count()
                    + $user->lostPets()->count()
                    + $user->foundPets()->count()
                    + $user->seenPets()->count()
                    + $user->commentsAuthored()->count(),
                'activities' => $user->activities()->limit(15)->get(),
            ];
        });

        return view('user-profile.show', [
            'user' => $user,
            'profile' => $user->profile,
            'lostPets' => $user->lostPets,
            'foundPets' => $user->foundPets,
            'seenPets' => $user->seenPets,
            'activityStats' => $activityStats,
            'activities' => $activityStats['activities'],
        ]);
    }
}
