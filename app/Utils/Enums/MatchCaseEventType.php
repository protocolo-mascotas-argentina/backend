<?php

namespace App\Utils\Enums;

/**
 * Typed timeline entries. Copy lives here rather than in the stored row, so the
 * wording of old events can change without a data migration.
 */
enum MatchCaseEventType: string
{
    case Whitelisted = 'whitelisted';
    case Notified = 'notified';
    case Reminded = 'reminded';
    case DecisionRecorded = 'decision_recorded';
    case MessagePosted = 'message_posted';
    case WhatsappLinkSent = 'whatsapp_link_sent';
    case StateChanged = 'state_changed';
    case ReunionFinalized = 'reunion_finalized';
    case ReunionRejected = 'reunion_rejected';
    case Reopened = 'reopened';
    case TokenRevoked = 'token_revoked';
    case ContactsRevealed = 'contacts_revealed';
    case ContactsHidden = 'contacts_hidden';
    case ContactsSeen = 'contacts_seen';
    case AbuseReported = 'abuse_reported';

    public function label(): string
    {
        return match ($this) {
            self::Whitelisted => 'Coincidencia habilitada para revisión',
            self::Notified => 'Avisamos a las dos partes',
            self::Reminded => 'Enviamos un recordatorio',
            self::DecisionRecorded => 'Una de las partes respondió',
            self::MessagePosted => 'Nuevo mensaje',
            self::WhatsappLinkSent => 'Enviamos el grupo de WhatsApp',
            self::StateChanged => 'Cambió el estado del caso',
            self::ReunionFinalized => 'Se confirmó el reencuentro',
            self::ReunionRejected => 'Un moderador rechazó el reencuentro',
            self::Reopened => 'Se reabrió el caso',
            self::TokenRevoked => 'Se revocó un enlace de acceso',
            self::ContactsRevealed => 'Compartimos los datos de contacto',
            self::ContactsHidden => 'Ocultamos los datos de contacto',
            self::ContactsSeen => 'Una de las partes vio los datos de contacto',
            self::AbuseReported => 'Se reportó un problema',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Whitelisted => '🔍',
            self::Notified, self::Reminded => '📣',
            self::DecisionRecorded => '🗳️',
            self::MessagePosted => '💬',
            self::WhatsappLinkSent => '📱',
            self::StateChanged => '🔄',
            self::ReunionFinalized => '🎉',
            self::ReunionRejected => '↩️',
            self::Reopened => '♻️',
            self::TokenRevoked => '🔒',
            self::ContactsRevealed => '📇',
            self::ContactsHidden => '🙈',
            self::ContactsSeen => '👀',
            self::AbuseReported => '🚨',
        };
    }
}
