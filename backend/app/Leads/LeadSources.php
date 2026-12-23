<?php

namespace CrmSaas\Leads;

/** Fixed lead-source categories, matching the reporting dashboard's breakdown. */
class LeadSources
{
    public const FACEBOOK = 'facebook';
    public const WHATSAPP = 'whatsapp';
    public const MESSENGER = 'messenger';
    public const PHONE = 'phone';
    public const WALK_IN = 'walk_in';
    public const REFERRAL = 'referral';

    /** @return array<string,string> slug => Bengali label */
    public static function labels(): array
    {
        return [
            self::FACEBOOK => 'Facebook/Internet',
            self::WHATSAPP => 'WhatsApp',
            self::MESSENGER => 'Messenger',
            self::PHONE => 'ফোন কল',
            self::WALK_IN => 'সরাসরি অফিসে এসেছেন',
            self::REFERRAL => 'রেফারেন্স/অন্যান্য',
        ];
    }

    public static function label(?string $slug): string
    {
        return self::labels()[$slug] ?? 'রেফারেন্স/অন্যান্য';
    }
}
