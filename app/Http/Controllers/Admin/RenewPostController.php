<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PetPostAbility;
use App\Enums\RenewalVerdict;
use App\Events\PostRenewed;
use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\Renewal\RenewalEligibility;
use App\Utils\Enums\PostStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RenewPostController extends Controller
{
    /**
     * @return JsonResponse
     */
    public function execute(Pet $pet, Request $request)
    {
        // $this->authorize('comment pet');
        $nin = $request->get('renewal_nin');
        $email = $request->get('renewal_email');
        $body = $request->get('renewal_body');
        $internal = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $user = auth()->user();

        $post = $pet->getPostModel();

        if (! ($post instanceof LostPet || $post instanceof FoundPet)) {
            return response()->json(['status' => 'error', 'msg' => 'Publicación no renovable'], 400);
        }

        if (is_null($user)) {
            logger()->info('GUEST USER Renewal attempt');

            return response()->json(['status' => 'error', 'msg' => 'No autenticado. Debés iniciar la sesión para poder renovar. Ponete en contacto por instagram o whatsapp para si necesitás ayuda para registrarte.'], 403);
        }

        if (! $user->can('edit pet') && ! $user->can('grant waiver') && ! $user->can(PetPostAbility::Manage, $post)) {
            return response()->json(['status' => 'error', 'msg' => 'No es tu publicación'], 403);
        }

        $verdict = app(RenewalEligibility::class)->verdict($post);

        if ($verdict === RenewalVerdict::Reunited) {
            return response()->json(['status' => 'error', 'msg' => 'No se puede renovar mascota ya reencontrada'], 400);
        }

        if ($verdict === RenewalVerdict::StillCurrent) {
            logger()->warning("Attempted to renewal of a post still current until {$post->expires_at}. UID={$user->id}");

            return response()->json(['status' => 'warning', 'msg' => 'Tu aviso todavía está vigente.'], 400);
        }

        event(new PostRenewed($user, $pet, $post));

        $post->petable->commentAsUser($user, 'renuevo publicación. '.$body);

        logger()->info("User renewed POST {$post}");

        return response()->json([
            'status' => 'success',
            'expires_at' => $post->expires_at->format('d/m/Y'),
            'msg' => 'Tu aviso se renovó hasta el '.$post->expires_at->format('d/m/Y').'.',
        ]);
    }

    /**
     * Renew lost pet post via signed URL (from email)
     */
    public function renewLostPet(Request $request, Pet $pet)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Enlace inválido o expirado');
        }

        $lostPet = $pet->lostPet()->with(['user'])->first();

        if (! $lostPet) {
            abort(404, 'Publicación de mascota perdida no encontrada');
        }

        if ($lostPet->status === PostStatus::REUNITED->value) {
            return redirect()->route('pet.profile', $pet->id)
                ->with('error', 'No se puede renovar una mascota ya reencontrada');
        }

        $user = $lostPet->user;

        // Handle email verification if user exists and email not verified
        if ($user && is_null($user->email_verified_at)) {
            $user->markEmailAsVerified();

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'type' => 'info',
                    'verification_method' => 'email_link_click',
                    'verification_source' => 'expiry_reminder_email',
                    'action_taken' => 'renew',
                    'pet_id' => $pet->id,
                ])
                ->log('verificó email');
        }

        // Track email response for analytics
        if ($user) {
            $daysExpired = $lostPet->expires_at ? (int) abs(now()->diffInDays($lostPet->expires_at, false)) : 0;

            activity()
                ->causedBy($user)
                ->performedOn($pet)
                ->withProperties([
                    'type' => 'info',
                    'email_type' => 'expiry_reminder',
                    'email_action' => 'renew',
                    'pet_id' => $pet->id,
                    'days_expired' => $daysExpired,
                ])
                ->log('respondió a recordatorio de vencimiento: renovar publicación');
        }

        // Trigger renewal event (RenewPost listener handles the actual renewal logic)
        event(new PostRenewed($lostPet->user, $pet, $lostPet));

        logger()->info("User renewed lost pet POST via email link: {$lostPet}");

        return redirect()->route('pet.profile', $pet->id)
            ->with('success', $this->renewalSuccessMessage($lostPet));
    }

    /**
     * Mark lost pet post as desisted via signed URL (from email)
     */
    public function desistLostPet(Request $request, Pet $pet)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Enlace inválido o expirado');
        }

        $lostPet = $pet->lostPet()->with(['user'])->first();

        if (! $lostPet) {
            abort(404, 'Publicación de mascota perdida no encontrada');
        }

        $user = $lostPet->user;

        // Handle email verification if user exists and email not verified
        if ($user && is_null($user->email_verified_at)) {
            $user->markEmailAsVerified();

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'type' => 'info',
                    'verification_method' => 'email_link_click',
                    'verification_source' => 'expiry_reminder_email',
                    'action_taken' => 'desist',
                    'pet_id' => $pet->id,
                ])
                ->log('verificó email');
        }

        // Track email response for analytics
        if ($user) {
            $daysExpired = $lostPet->expires_at ? (int) abs(now()->diffInDays($lostPet->expires_at, false)) : 0;

            activity()
                ->causedBy($user)
                ->performedOn($pet)
                ->withProperties([
                    'type' => 'info',
                    'email_type' => 'expiry_reminder',
                    'email_action' => 'desist',
                    'pet_id' => $pet->id,
                    'days_expired' => $daysExpired,
                ])
                ->log('respondió a recordatorio de vencimiento: desistir de búsqueda');
        }

        $lostPet->update([
            'status' => PostStatus::DESISTED->value,
        ]);

        logger()->info("User desisted lost pet POST via email link: {$lostPet}");

        return redirect()->route('pet.profile', $pet->id)
            ->with('success', 'Has desistido de la búsqueda. Gracias por actualizar el estado.');
    }

    /**
     * Renew found pet post via signed URL (from email)
     */
    public function renewFoundPet(Request $request, Pet $pet)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Enlace inválido o expirado');
        }

        $foundPet = $pet->foundPet()->with(['user'])->first();

        if (! $foundPet) {
            abort(404, 'Publicación de mascota encontrada no encontrada');
        }

        if ($foundPet->status === PostStatus::REUNITED->value) {
            return redirect()->route('pet.profile', $pet->id)
                ->with('error', 'No se puede renovar una mascota ya reencontrada');
        }

        $user = $foundPet->user;

        // Handle email verification if user exists and email not verified
        if ($user && is_null($user->email_verified_at)) {
            $user->markEmailAsVerified();

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'type' => 'info',
                    'verification_method' => 'email_link_click',
                    'verification_source' => 'expiry_reminder_email',
                    'action_taken' => 'renew',
                    'pet_id' => $foundPet->petable_id,
                ])
                ->log('verificó email');
        }

        // Track email response for analytics
        if ($user) {
            $daysExpired = $foundPet->expires_at ? (int) abs(now()->diffInDays($foundPet->expires_at, false)) : 0;

            activity()
                ->causedBy($user)
                ->performedOn($pet)
                ->withProperties([
                    'type' => 'info',
                    'email_type' => 'expiry_reminder',
                    'email_action' => 'renew',
                    'pet_id' => $pet->id,
                    'days_expired' => $daysExpired,
                ])
                ->log('respondió a recordatorio de vencimiento: renovar publicación');
        }

        // Trigger renewal event (RenewPost listener handles the actual renewal logic)
        event(new PostRenewed($foundPet->user, $pet, $foundPet));

        logger()->info("User renewed found pet POST via email link: {$foundPet}");

        return redirect()->route('pet.profile', $pet->id)
            ->with('success', $this->renewalSuccessMessage($foundPet));
    }

    protected function renewalSuccessMessage(LostPet|FoundPet $post): string
    {
        $window = $post->renewalWindowLabel();
        $expiry = $post->expires_at->format('d/m/Y');

        return "Tu publicación ha sido renovada exitosamente por {$window} más. Vence el {$expiry}.";
    }

    /**
     * Mark found pet post as adopted via signed URL (from email)
     */
    public function adoptedFoundPet(Request $request, Pet $pet)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Enlace inválido o expirado');
        }

        $foundPet = $pet->foundPet()->with(['user'])->first();

        if (! $foundPet) {
            abort(404, 'Publicación de mascota encontrada no encontrada');
        }

        $user = $foundPet->user;

        // Handle email verification if user exists and email not verified
        if ($user && is_null($user->email_verified_at)) {
            $user->markEmailAsVerified();

            activity()
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'type' => 'info',
                    'verification_method' => 'email_link_click',
                    'verification_source' => 'expiry_reminder_email',
                    'action_taken' => 'adopted',
                    'pet_id' => $foundPet->petable_id,
                ])
                ->log('verificó email');
        }

        // Track email response for analytics
        if ($user) {
            $daysExpired = $foundPet->expires_at ? (int) abs(now()->diffInDays($foundPet->expires_at, false)) : 0;

            activity()
                ->causedBy($user)
                ->performedOn($pet)
                ->withProperties([
                    'type' => 'info',
                    'email_type' => 'expiry_reminder',
                    'email_action' => 'adopted',
                    'pet_id' => $pet->id,
                    'days_expired' => $daysExpired,
                ])
                ->log('respondió a recordatorio de vencimiento: mascota adoptada');
        }

        $foundPet->update([
            'status' => PostStatus::ADOPTED->value,
        ]);

        logger()->info("User marked found pet POST as adopted via email link: {$foundPet}");

        return redirect()->route('pet.profile', $pet->id)
            ->with('success', 'Marcaste la mascota como adoptada.');
    }
}
