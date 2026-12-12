<?php

namespace App\Http\Controllers;

use App\Services\PhotoLookup\ExtensionTokens;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Where the browser extension is connected to an account: the person approves
 * here, the page hands the new token to the extension (its content script
 * reads it from the page, so it never travels in a URL), and every connected
 * browser can be disconnected later.
 */
class ExtensionConnectController extends Controller
{
    public function __construct(private ExtensionTokens $tokens) {}

    public function show(Request $request): View
    {
        return view('extension.connect', [
            'connections' => $this->tokens->of($request->user()),
        ]);
    }

    public function store(Request $request): Response
    {
        $token = $this->tokens->issue($request->user());

        activity()
            ->causedBy($request->user())
            ->withProperties(['type' => 'info'])
            ->log('conectó la extensión del navegador');

        return response()
            ->view('extension.connected', ['token' => $token])
            ->header('Cache-Control', 'no-store, private');
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $this->tokens->revoke($request->user(), $token);

        return redirect()->route('extension.connect')->with('status', 'Desconectamos ese navegador.');
    }
}
