<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Settings\CommunitySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunitySettingsController extends Controller
{
    /**
     * Display the community (Telegram and WhatsApp invites) settings form.
     */
    public function index(CommunitySettings $settings): View
    {
        $this->authorize('system');

        return view('admin.community.index', [
            'settings' => $settings,
        ]);
    }

    /**
     * Persist the community invite links.
     */
    public function update(Request $request, CommunitySettings $settings): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'telegram_invite_url' => ['nullable', 'url', 'max:2048', 'starts_with:https://t.me/,https://telegram.me/'],
            'whatsapp_group_url' => ['nullable', 'url', 'max:2048', 'starts_with:https://chat.whatsapp.com/'],
        ], [], [
            'telegram_invite_url' => 'enlace de invitación de Telegram',
            'whatsapp_group_url' => 'enlace de invitación de WhatsApp',
        ]);

        $previous = [
            'telegram' => $settings->telegramInviteUrl,
            'whatsapp' => $settings->whatsappGroupUrl,
        ];

        $settings->telegramInviteUrl = trim((string) ($validated['telegram_invite_url'] ?? ''));
        $settings->whatsappGroupUrl = trim((string) ($validated['whatsapp_group_url'] ?? ''));
        $settings->save();

        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'from' => $previous,
                'to' => [
                    'telegram' => $settings->telegramInviteUrl,
                    'whatsapp' => $settings->whatsappGroupUrl,
                ],
            ])
            ->log('Actualizó los enlaces de invitación a la comunidad');

        return redirect()
            ->route('admin.community.index')
            ->with('success', 'Enlaces de invitación actualizados.');
    }
}
