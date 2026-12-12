<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gathering;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminGatheringsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:system']);
    }

    /**
     * Display a listing of gatherings for admin.
     */
    public function index(): View
    {
        $query = Gathering::with(['users', 'creator'])
            ->withCount('users')
            ->latest();

        // Filter by verification status
        if (request()->has('verified') && request('verified') !== '') {
            $query->where('is_verified', request('verified') == '1');
        }

        // Search by name
        if (request()->has('search') && request('search')) {
            $query->where('name', 'like', '%'.request('search').'%');
        }

        $gatherings = $query->paginate(50);

        return view('admin.gatherings.index', compact('gatherings'));
    }

    /**
     * Toggle gathering verification status.
     */
    public function verify(Gathering $gathering): RedirectResponse
    {
        $this->authorize('verify', Gathering::class);

        $gathering->update([
            'is_verified' => ! $gathering->is_verified,
        ]);

        // Log activity
        activity()
            ->performedOn($gathering)
            ->causedBy(auth()->user())
            ->withProperties(['is_verified' => $gathering->is_verified])
            ->log($gathering->is_verified ? 'verificó la agrupación' : 'removió la verificación de la agrupación');

        $message = $gathering->is_verified
            ? 'Agrupación verificada exitosamente.'
            : 'Verificación removida exitosamente.';

        return back()->with('success', $message);
    }
}
