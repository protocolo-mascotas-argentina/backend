<?php

namespace App\Utils\Enums;

enum PhoneReportChannel: string
{
    case VoiceCall = 'voice_call';
    case WhatsApp = 'whatsapp';
    case Sms = 'sms';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VoiceCall => 'Llamada de voz',
            self::WhatsApp => 'WhatsApp',
            self::Sms => 'SMS',
            self::Other => 'Otro',
        };
    }
}
