<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Calcos\RevokeCalcoPackage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RevokeCalcoPackageRequest;
use App\Models\CalcoPackage;
use App\Services\Calcos\CalcoAccessReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every calco package handed out, with its downloads, and staff withdrawing
 * one (optionally with the account behind it).
 */
class CalcoPackagesAdminController extends Controller
{
    private const int PER_PAGE = 25;

    public const array FILTERS = [
        'vigentes' => 'Descargables',
        'vencidos' => 'Vencidos',
        'revocados' => 'Revocados',
        'todos' => 'Todos',
    ];

    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('estado'), self::FILTERS) ? (string) $request->query('estado') : 'vigentes';
        $search = trim((string) $request->query('q'));

        $packages = CalcoPackage::query()
            ->with(['user', 'versions.calcoModel', 'revoker', 'hits' => fn ($query) => $query->latest('id')->limit(5)])
            ->withCount('hits')
            ->when($filter === 'vigentes', fn ($query) => $query->downloadable())
            ->when($filter === 'vencidos', fn ($query) => $query->whereNull('revoked_at')->where('expires_at', '<=', now()))
            ->when($filter === 'revocados', fn ($query) => $query->whereNotNull('revoked_at'))
            ->when($search !== '', fn ($query) => CalcoPackage::isReference($search)
                ? $query->whereReference($search)
                : $query->whereHas('user', fn ($users) => $users->where('email', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%')))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.calcos.packages', [
            'packages' => $packages,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'search' => $search,
        ]);
    }

    public function revoke(RevokeCalcoPackageRequest $request, CalcoPackage $calcoPackage, RevokeCalcoPackage $revoke, CalcoAccessReview $review): RedirectResponse
    {
        $revoke->handle($calcoPackage, $request->user(), $request->validated('reason'));

        if ($request->boolean('block') && $calcoPackage->user !== null) {
            $review->block($calcoPackage->user, $request->user(), $request->validated('reason'));
        }

        return back()->with('success', "Revocado el paquete {$calcoPackage->code()}.");
    }
}
