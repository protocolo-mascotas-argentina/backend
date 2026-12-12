<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Spatie\Activitylog\Models\Activity;

class UserActivityController extends Controller
{
    public function show(User $user): View
    {
        $this->authorize('track users');

        $activities = Activity::causedBy($user)
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        $formSubmissions = $user->formSubmissions()
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        $lostPets = $user->lostPets()
            ->with('petable')
            ->orderBy('created_at', 'desc')
            ->get();

        $foundPets = $user->foundPets()
            ->with('petable')
            ->orderBy('created_at', 'desc')
            ->get();

        $seenPets = $user->seenPets()
            ->with('petable')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.users.activity', [
            'user' => $user,
            'activities' => $activities,
            'formSubmissions' => $formSubmissions,
            'lostPets' => $lostPets,
            'foundPets' => $foundPets,
            'seenPets' => $seenPets,
        ]);
    }
}
