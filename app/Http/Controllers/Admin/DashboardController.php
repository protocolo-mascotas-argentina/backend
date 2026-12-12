<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Family\FamilyRoster;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, FamilyRoster $familyRoster)
    {
        $user = auth()->user();

        $rolesCount = $user->roles()->count();

        $isPendingRole = $rolesCount === 0;

        $lostPets = $user->lostPets()->limit(1)->get();
        $foundPets = $user->foundPets()->limit(1)->get();
        $seenPets = $user->seenPets()->limit(1)->get();

        return view('admin.dashboard.index', [
            'isPendingRole' => $isPendingRole,
            'lostPets' => $lostPets,
            'foundPets' => $foundPets,
            'seenPets' => $seenPets,
            'familiesCount' => $user->can('manage posts') ? $familyRoster->familiesCount() : null,
        ]);
    }
}
