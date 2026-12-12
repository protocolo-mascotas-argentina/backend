<?php

namespace App\Services\Community;

use App\Models\FormSubmission;
use App\Models\User;
use App\Settings\CommunitySettings;
use App\Utils\Enums\FormType;

/**
 * The official community groups (WhatsApp and Telegram) offered to families
 * running a lost or found case. Invite links are private: they are only handed
 * to someone who proves they have a case, never to an anonymous visitor.
 */
class CommunityInvites
{
    private const CASE_FORM_TYPES = [
        FormType::LOST_DOG,
        FormType::LOST_CAT,
        FormType::FOUND_DOG,
        FormType::FOUND_CAT,
    ];

    public function __construct(private CommunitySettings $settings) {}

    public function whatsappUrl(): string
    {
        return trim($this->settings->whatsappGroupUrl);
    }

    public function telegramUrl(): string
    {
        return trim($this->settings->telegramInviteUrl);
    }

    public function isConfigured(): bool
    {
        return $this->whatsappUrl() !== '' || $this->telegramUrl() !== '';
    }

    /**
     * A registered user with a verified email and at least one active post.
     */
    public function isEligibleUser(?User $user): bool
    {
        return $user !== null
            && $user->email_verified_at !== null
            && $user->hasActivePetPost();
    }

    /**
     * Holding the token of a lost or found submission is proof enough: the
     * family has just filled in the form, which is the moment they most need
     * company, and the post may not even be processed yet.
     */
    public function isCaseSubmission(FormSubmission $formSubmission): bool
    {
        return in_array(FormType::tryFrom((string) $formSubmission->type), self::CASE_FORM_TYPES, true);
    }
}
