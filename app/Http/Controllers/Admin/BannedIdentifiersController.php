<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannedIdentifierType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannedIdentifierRequest;
use App\Models\BannedIdentifier;
use App\Services\Bans\BanList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The ban list: entries made when a user is banned, plus any an admin adds
 * by hand (an email that never registered, a known social account).
 */
class BannedIdentifiersController extends Controller
{
    private const int PER_PAGE = 50;

    public function index(): View
    {
        return view('admin.banned-identifiers.index', [
            'entries' => BannedIdentifier::query()->with(['user', 'addedBy'])->latest()->paginate(self::PER_PAGE),
            'types' => BannedIdentifierType::cases(),
        ]);
    }

    public function store(StoreBannedIdentifierRequest $request, BanList $banList): RedirectResponse
    {
        $type = BannedIdentifierType::from($request->validated('type'));
        $entry = $banList->add($type, $request->validated('value'), $request->validated('reason'), $request->user());

        activity()
            ->causedBy($request->user())
            ->withProperties(['type' => 'warning', 'identifier_type' => $type->value, 'display' => $entry->display])
            ->log('Agregó un dato a la lista de bloqueo');

        return redirect()->route('admin.banned-identifiers.index')
            ->with('success', $entry->wasRecentlyCreated ? "{$entry->display} quedó bloqueado." : "{$entry->display} ya estaba en la lista.");
    }

    public function destroy(Request $request, BannedIdentifier $bannedIdentifier): RedirectResponse
    {
        $bannedIdentifier->delete();

        activity()
            ->causedBy($request->user())
            ->withProperties(['type' => 'warning', 'identifier_type' => $bannedIdentifier->type->value, 'display' => $bannedIdentifier->display])
            ->log('Quitó un dato de la lista de bloqueo');

        return redirect()->route('admin.banned-identifiers.index')
            ->with('success', "{$bannedIdentifier->display} ya no está bloqueado.");
    }
}
