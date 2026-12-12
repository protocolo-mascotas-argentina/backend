<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserFollowupEmail;
use App\Models\User;
use App\Services\Mail\OutboundMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserFollowupEmailsController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->get('filter', 'pending');

        $query = User::query()
            ->whereNotNull('email_verified_at')
            ->doesntHave('lostPets')
            ->doesntHave('foundPets')
            ->doesntHave('seenPets')
            ->whereDoesntHave('formSubmissions', function ($q) {
                $q->whereHas('quickSightseeing');
            });

        switch ($filter) {
            case 'pending':
                $query->whereNull('followup_email_sent_at')
                    ->whereNull('email_bounced_at');
                break;

            case 'sent':
                $query->whereNotNull('followup_email_sent_at');
                break;

            case 'bounced':
                $query->whereNotNull('email_bounced_at');
                break;

            case 'all':
            default:
                break;
        }

        $query->orderBy('created_at', 'asc');

        $users = $query->paginate(50);

        $users->getCollection()->transform(function ($user) {
            $user->can_send_email = $user->email_bounced_at === null
                && $user->followup_email_sent_at === null
                && $user->email !== null;

            return $user;
        });

        return view('admin.user-followup.index', [
            'users' => $users,
            'filter' => $filter,
            'whatsappConfigured' => ! empty(config('biz.whatsapp_support_phone')),
        ]);
    }

    public function send(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $force = $request->boolean('force');

        $whatsappPhone = config('biz.whatsapp_support_phone');
        if (empty($whatsappPhone)) {
            $message = 'Error: No hay número de WhatsApp configurado. Configurá BIZ_WHATSAPP_SUPPORT_PHONE en el archivo .env';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }

            return redirect()->back()->with('error', $message);
        }

        if (! $force) {
            if ($user->followup_email_sent_at) {
                $message = 'Ya se envió un email de seguimiento a este usuario el '.
                    $user->followup_email_sent_at->format('d/m/Y H:i').'. Usa "Forzar envío" para enviar de nuevo.';

                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }

                return redirect()->back()->with('error', $message);
            }

            if ($user->email_bounced_at) {
                $message = 'El email de este usuario ha rebotado previamente. Usa "Forzar envío" si deseas enviar de todos modos.';

                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $message], 400);
                }

                return redirect()->back()->with('error', $message);
            }
        }

        if (! $user->email) {
            $message = 'Este usuario no tiene un email registrado.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 400);
            }

            return redirect()->back()->with('error', $message);
        }

        $whatsappUrl = 'https://wa.me/'.preg_replace('/[^0-9]/', '', $whatsappPhone);

        try {
            OutboundMail::send(new UserFollowupEmail(
                user: $user,
                whatsappUrl: $whatsappUrl
            ));

            $user->update(['followup_email_sent_at' => now()]);

            $message = "Email de seguimiento encolado para {$user->email}";

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => [
                        'sent_at' => now()->format('d/m/Y H:i'),
                    ],
                ]);
            }

            return redirect()->back()->with('success', $message);

        } catch (\Exception $e) {
            $message = 'Error al enviar el email: '.$e->getMessage();

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $message], 500);
            }

            return redirect()->back()->with('error', $message);
        }
    }
}
