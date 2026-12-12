<?php

namespace App\Enums;

/**
 * Kinds of in-app (bell) notifications. Every case is user-configurable: it can
 * be muted (still listed, never lights the red dot) or disabled (never created
 * at all). Absence of a preference row means enabled and unmuted.
 */
enum NotificationType: string
{
    case MatchDetected = 'match_detected';
    case SightingMatchDetected = 'sighting_match_detected';
    case SightingFollowup = 'sighting_followup';
    case MatchCaseUpdate = 'match_case_update';
    case PostComment = 'post_comment';
    case PostMessage = 'post_message';
    case PostLifecycle = 'post_lifecycle';
    case PostFamily = 'post_family';
    case Announcement = 'announcement';
    case ModerationQueue = 'moderation_queue';
    case ReviewListUpdate = 'review_list_update';
    case Reputation = 'reputation';
    case Gathering = 'gathering';
    case InstagramShared = 'instagram_shared';
    case SocialLead = 'social_lead';

    public function label(): string
    {
        return match ($this) {
            self::MatchDetected => 'Posibles similitudes para revisar',
            self::SightingMatchDetected => 'Posibles avistajes',
            self::SightingFollowup => 'Novedades de mis avistajes',
            self::MatchCaseUpdate => 'Novedades de mis coincidencias',
            self::PostComment => 'Comentarios en mis publicaciones',
            self::PostMessage => 'Emails de mensajes nuevos',
            self::PostLifecycle => 'Estado de mis publicaciones',
            self::PostFamily => 'Familia de mis publicaciones',
            self::Announcement => 'Novedades de Misión Mascota',
            self::ModerationQueue => 'Tareas de moderación',
            self::ReviewListUpdate => 'Respuestas a mis listas de revisión',
            self::Reputation => 'Mi confianza',
            self::Gathering => 'Mis agrupaciones',
            self::InstagramShared => 'Mis casos en Instagram',
            self::SocialLead => 'Publicaciones en redes para revisar',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::MatchDetected => 'Cuando el motor de comparación encuentra una mascota parecida a la tuya.',
            self::SightingMatchDetected => 'Cuando alguien acaba de ver por la calle una mascota parecida a la que buscás.',
            self::SightingFollowup => 'Cuando aparece una mascota perdida parecida a una que viste y reportaste. También te mandamos un email, como mucho uno por día.',
            self::MatchCaseUpdate => 'Movimientos dentro de una coincidencia que estás revisando: respuestas, mensajes y cierres.',
            self::PostComment => 'Cuando alguien comenta en una mascota que publicaste.',
            self::PostMessage => 'Te mandamos un email cuando alguien te escribe en tu bandeja de mensajes. Los mensajes en sí se ven en el sobre de la barra superior.',
            self::PostLifecycle => 'Vencimientos, renovaciones y reencuentros de tus publicaciones.',
            self::PostFamily => 'Cuando alguien se suma o deja de gestionar una publicación con vos, o te ofrecen quedarte a cargo.',
            self::Announcement => 'Avisos generales del equipo para toda la comunidad.',
            self::ModerationQueue => 'Reportes que esperan revisión del equipo, como los reencuentros pendientes de aprobación.',
            self::ReviewListUpdate => 'Cuando una familia responde una coincidencia de una lista de revisión que armaste.',
            self::Reputation => 'Cuando ganás una huella nueva o cambia algo en la confianza de tu cuenta.',
            self::Gathering => 'Invitaciones a compartir casos en Instagram y avisos de las agrupaciones que administrás.',
            self::InstagramShared => 'Cuando compartimos tu caso en la cuenta de Instagram de Misión Mascota.',
            self::SocialLead => 'Cuando alguien encuentra en Facebook o Instagram una publicación que puede ser sobre tu caso.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::MatchDetected => '🔍',
            self::SightingMatchDetected => '👀',
            self::SightingFollowup => '🔎',
            self::MatchCaseUpdate => '🤝',
            self::PostComment => '💬',
            self::PostMessage => '✉️',
            self::PostLifecycle => '📌',
            self::PostFamily => '👪',
            self::Announcement => '📣',
            self::ModerationQueue => '🛠️',
            self::ReviewListUpdate => '📋',
            self::Reputation => '🐾',
            self::Gathering => '📸',
            self::InstagramShared => '📣',
            self::SocialLead => '🔗',
        };
    }

    /**
     * Staff-only types are never offered to the community: the panel hides them
     * from anyone lacking the permission that makes them meaningful.
     */
    public function staffPermission(): ?string
    {
        return match ($this) {
            self::ModerationQueue => 'view reunited',
            self::ReviewListUpdate => 'manage lists',
            default => null,
        };
    }

    /**
     * Whether a push copy goes out when the person has not chosen. Urgent,
     * search-moving types are on; the rest stay in the bell unless asked.
     */
    public function pushesByDefault(): bool
    {
        return match ($this) {
            self::MatchDetected,
            self::SightingMatchDetected,
            self::SightingFollowup,
            self::MatchCaseUpdate,
            self::PostMessage,
            self::PostFamily,
            self::InstagramShared,
            self::SocialLead => true,
            default => false,
        };
    }

    /**
     * Inbox messages never reach the bell and this type's bell switch means
     * "email me", so its push answers only to its own push switch.
     */
    public function pushFollowsBell(): bool
    {
        return $this !== self::PostMessage;
    }

    /**
     * General notifications are written once and shared by every user, instead
     * of being addressed to a single notifiable.
     */
    public function isGeneral(): bool
    {
        return $this === self::Announcement;
    }

    /**
     * @return array<int, self>
     */
    public static function personalCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => ! $type->isGeneral()));
    }
}
