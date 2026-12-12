<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\User;
use App\Services\Posts\DesistBouncedPosts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MailgunWebhookController extends Controller
{
    /**
     * Handle permanent failure webhook from Mailgun: block the address and
     * withdraw the expired posts it left unreachable, like the nightly poll.
     */
    public function permanentFailure(Request $request, DesistBouncedPosts $desistBouncedPosts): JsonResponse
    {
        // Verify webhook signature
        if (! $this->verifySignature($request)) {
            Log::warning('Mailgun webhook signature verification failed', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // Extract event data
        $eventData = $request->input('event-data', []);
        $email = $eventData['recipient'] ?? null;
        $severity = $eventData['severity'] ?? null;
        $reason = $eventData['reason'] ?? 'unknown';
        $deliveryStatus = $eventData['delivery-status'] ?? [];
        $code = $deliveryStatus['code'] ?? null;

        // Validate that this is a permanent failure
        if ($severity !== 'permanent') {
            Log::info('Mailgun webhook received non-permanent failure, ignoring', [
                'email' => $email,
                'severity' => $severity,
            ]);

            return response()->json(['message' => 'Not a permanent failure, ignored'], 200);
        }

        if (! $email) {
            Log::warning('Mailgun webhook received without email address');

            return response()->json(['error' => 'No email address provided'], 400);
        }

        // Block the email in users and contacts tables
        $blocked = $this->blockEmail($email, $code, $reason);
        $desisted = $desistBouncedPosts->handle($email)->count();

        Log::info('Mailgun permanent failure processed', [
            'email' => $email,
            'code' => $code,
            'reason' => $reason,
            'blocked' => $blocked,
            'desisted' => $desisted,
        ]);

        return response()->json([
            'message' => 'Permanent failure processed',
            'email' => $email,
            'blocked' => $blocked,
            'desisted' => $desisted,
        ], 200);
    }

    /**
     * Verify Mailgun webhook signature
     */
    protected function verifySignature(Request $request): bool
    {
        $signingKey = config('services.mailgun.webhook_signing_key');

        if (! $signingKey) {
            Log::error('Mailgun webhook signing key not configured');

            return false;
        }

        $timestamp = $request->input('signature.timestamp');
        $token = $request->input('signature.token');
        $signature = $request->input('signature.signature');

        if (! $timestamp || ! $token || ! $signature) {
            return false;
        }

        // Check timestamp to prevent replay attacks (signature valid for 15 minutes)
        if (abs(time() - $timestamp) > 900) {
            Log::warning('Mailgun webhook signature timestamp too old', [
                'timestamp' => $timestamp,
                'age_seconds' => abs(time() - $timestamp),
            ]);

            return false;
        }

        // Calculate expected signature
        $expectedSignature = hash_hmac('sha256', $timestamp.$token, $signingKey);

        // Use timing-safe comparison
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Block an email address in users and contacts tables
     */
    protected function blockEmail(string $email, ?string $code, string $reason): bool
    {
        $blocked = false;

        // Prepare bounce type (code + reason)
        $bounceType = $code ? "{$code}: {$reason}" : $reason;

        // Block in users table
        $usersUpdated = User::where('email', $email)
            ->whereNull('email_bounced_at')
            ->update([
                'email_bounced_at' => now(),
                'email_bounce_type' => $bounceType,
            ]);

        if ($usersUpdated > 0) {
            Log::info("Blocked {$usersUpdated} user(s) with email: {$email}");
            $blocked = true;
        }

        // Block in contacts table
        $contactsUpdated = Contact::where('email', $email)
            ->whereNull('email_bounced_at')
            ->update([
                'email_bounced_at' => now(),
                'email_bounce_type' => $bounceType,
            ]);

        if ($contactsUpdated > 0) {
            Log::info("Blocked {$contactsUpdated} contact(s) with email: {$email}");
            $blocked = true;
        }

        return $blocked;
    }
}
