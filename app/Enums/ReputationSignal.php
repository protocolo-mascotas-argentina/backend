<?php

namespace App\Enums;

/**
 * Everything that moves an account's reputation. Automatic signals are read
 * from the rows that prove them (`ReputationCollector`); manual ones are
 * recorded by staff. Weights are defaults: `ReputationSettings::weights` may
 * override any of them.
 */
enum ReputationSignal: string
{
    case EmailVerified = 'email_verified';
    case SocialLogin = 'social_login';
    case AccountAge = 'account_age';
    /** No longer collected (payments were removed); kept so older ledger rows still read. */
    case PaymentTransfer = 'payment_transfer';

    case PostPublished = 'post_published';
    case LostReunited = 'lost_reunited';
    case FoundReturned = 'found_returned';
    case SightingReunited = 'sighting_reunited';
    case SightingReported = 'sighting_reported';
    case SightingLinked = 'sighting_linked';
    case VoteAgreed = 'vote_agreed';
    case TestimonialApproved = 'testimonial_approved';
    case MissionCheckin = 'mission_checkin';
    case NetworkRole = 'network_role';
    case CalcoDifusor = 'calco_difusor';
    case CoManager = 'co_manager';
    case LegacyVerified = 'legacy_verified';
    case CalcoBlocked = 'calco_blocked';
    case BlockedByMany = 'blocked_by_many';

    case InPerson = 'in_person';
    case CommunityMember = 'community_member';
    case CommunityActive = 'community_active';
    case SearchWalk = 'search_walk';
    case ScamReportUpheld = 'scam_report_upheld';
    case StaffBonus = 'staff_bonus';
    case MessageReportUpheld = 'message_report_upheld';
    case ScamPhone = 'scam_phone';
    case FraudulentPost = 'fraudulent_post';
    case SpamPosts = 'spam_posts';
    case CommunityRemoved = 'community_removed';
    case PaymentDispute = 'payment_dispute';
    case StaffPenalty = 'staff_penalty';

    private const XS = 1;

    private const S = 3;

    private const M = 8;

    private const L = 20;

    public function label(): string
    {
        return match ($this) {
            self::EmailVerified => 'Email verificado',
            self::SocialLogin => 'Cuenta vinculada a Google o Facebook',
            self::AccountAge => 'Cuenta con más de 90 días',
            self::PaymentTransfer => 'Pago validado por transferencia',
            self::PostPublished => 'Publicó un aviso de perdido o encontrado',
            self::LostReunited => 'Su mascota perdida volvió a casa',
            self::FoundReturned => 'Devolvió una mascota encontrada a su familia',
            self::SightingReunited => 'Su avistaje terminó en un reencuentro',
            self::SightingReported => 'Reportó un avistaje',
            self::SightingLinked => 'El equipo vinculó su avistaje a un caso',
            self::VoteAgreed => 'Votó una coincidencia que se confirmó',
            self::TestimonialApproved => 'Dejó un testimonio aprobado',
            self::MissionCheckin => 'Completó una misión de su red local',
            self::NetworkRole => 'Coordina o modera una red local',
            self::CalcoDifusor => 'Difunde calcos',
            self::CoManager => 'Ayuda a gestionar un aviso',
            self::LegacyVerified => 'Verificación anterior del equipo',
            self::CalcoBlocked => 'Bloqueo para los archivos de calcos',
            self::BlockedByMany => 'Bloqueado por varias personas',
            self::InPerson => 'Lo vimos en persona',
            self::CommunityMember => 'Está en la comunidad de WhatsApp o Telegram',
            self::CommunityActive => 'Participa activamente en la comunidad',
            self::SearchWalk => 'Participó de una caminata solidaria',
            self::ScamReportUpheld => 'Su denuncia de estafa fue confirmada',
            self::StaffBonus => 'Reconocimiento del equipo',
            self::MessageReportUpheld => 'Mensaje reportado y confirmado',
            self::ScamPhone => 'Su teléfono fue denunciado por estafa',
            self::FraudulentPost => 'Publicación falsa o fraudulenta',
            self::SpamPosts => 'Publicaciones duplicadas o spam',
            self::CommunityRemoved => 'Expulsado de la comunidad',
            self::PaymentDispute => 'Contracargo o disputa de pago',
            self::StaffPenalty => 'Sanción del equipo',
        };
    }

    /**
     * How the person reads a negative signal about themselves: the category,
     * never who reported or the details.
     */
    public function selfDescription(): string
    {
        return match ($this) {
            self::CalcoBlocked => 'El equipo bloqueó tu acceso a los archivos de calcos.',
            self::BlockedByMany => 'Varias personas te bloquearon en los mensajes en poco tiempo.',
            self::MessageReportUpheld => 'Un mensaje tuyo fue reportado y el equipo confirmó el reporte.',
            self::ScamPhone => 'Un teléfono tuyo fue denunciado por estafa y el equipo lo confirmó.',
            self::FraudulentPost => 'El equipo quitó una publicación tuya por falsa o fraudulenta.',
            self::SpamPosts => 'El equipo encontró publicaciones duplicadas o spam en tu cuenta.',
            self::CommunityRemoved => 'Te retiraron de la comunidad de WhatsApp o Telegram.',
            self::PaymentDispute => 'Hubo un contracargo o una disputa sobre un pago tuyo.',
            self::StaffPenalty => 'El equipo registró una sanción en tu cuenta.',
            default => $this->label(),
        };
    }

    public function defaultWeight(): int
    {
        return match ($this) {
            self::EmailVerified, self::SocialLogin, self::AccountAge, self::PostPublished,
            self::SightingReported, self::VoteAgreed, self::CalcoDifusor, self::CoManager => self::XS,
            self::PaymentTransfer, self::LostReunited, self::SightingLinked,
            self::TestimonialApproved, self::MissionCheckin, self::NetworkRole, self::CommunityMember,
            self::ScamReportUpheld, self::StaffBonus => self::S,
            self::FoundReturned, self::LegacyVerified, self::InPerson, self::CommunityActive, self::SearchWalk => self::M,
            self::SightingReunited => self::L,
            self::BlockedByMany, self::SpamPosts, self::StaffPenalty => -self::S,
            self::CalcoBlocked, self::MessageReportUpheld, self::CommunityRemoved, self::PaymentDispute => -self::M,
            self::ScamPhone, self::FraudulentPost => -self::L,
        };
    }

    /**
     * How many events of this signal count at once (the most recent ones).
     * Null means no cap.
     */
    public function cap(): ?int
    {
        return match ($this) {
            self::EmailVerified, self::SocialLogin, self::AccountAge,
            self::PaymentTransfer, self::TestimonialApproved, self::NetworkRole, self::CalcoDifusor,
            self::LegacyVerified, self::CalcoBlocked, self::BlockedByMany, self::InPerson,
            self::CommunityMember, self::CommunityActive => 1,
            self::CoManager => 2,
            self::PostPublished, self::SightingLinked, self::ScamReportUpheld => 3,
            self::SightingReported, self::MissionCheckin => 5,
            self::VoteAgreed => 10,
            default => null,
        };
    }

    public function isNegative(): bool
    {
        return $this->defaultWeight() < 0;
    }

    /**
     * Recorded by staff from the admin screen, as opposed to read from the
     * rows that prove it.
     */
    public function isManual(): bool
    {
        return in_array($this, [
            self::InPerson, self::CommunityMember, self::CommunityActive, self::SearchWalk,
            self::ScamReportUpheld, self::StaffBonus, self::MessageReportUpheld, self::ScamPhone,
            self::FraudulentPost, self::SpamPosts, self::CommunityRemoved, self::PaymentDispute,
            self::StaffPenalty,
        ], true);
    }

    /**
     * Staff choose the weight of these each time.
     */
    public function hasCustomWeight(): bool
    {
        return in_array($this, [self::StaffBonus, self::StaffPenalty], true);
    }

    /**
     * Someone other than the account vouched for it: the team, a moderator
     * approving a reunion, a network electing a coordinator. Colaboración
     * confirmada needs at least one of these.
     */
    public function isConfirmed(): bool
    {
        return in_array($this, [
            self::LostReunited, self::FoundReturned, self::SightingReunited, self::SightingLinked,
            self::TestimonialApproved, self::NetworkRole, self::LegacyVerified, self::InPerson,
            self::CommunityMember, self::CommunityActive, self::SearchWalk, self::ScamReportUpheld,
            self::StaffBonus,
        ], true);
    }

    /**
     * A negative a person on the team decided. Only those can take an account
     * to Con restricciones; crowd signals alone never do.
     */
    public function isStaffDecided(): bool
    {
        return $this->isNegative() && $this !== self::BlockedByMany;
    }

    public function neverExpires(): bool
    {
        return $this === self::InPerson;
    }

    /**
     * @return array<int, self>
     */
    public static function manualCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $signal): bool => $signal->isManual()));
    }
}
