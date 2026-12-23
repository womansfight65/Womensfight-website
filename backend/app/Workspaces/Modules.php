<?php

namespace CrmSaas\Workspaces;

/** The subset of CRM modules a business owner may turn off entirely (Module Manager, foundation slice). */
class Modules
{
    public const JOBS = 'jobs';
    public const REPORTS = 'reports';

    /** @return array<string,string> module slug => Bengali label, in display order */
    public static function optional(): array
    {
        return [
            self::JOBS => 'কাজের হিসাব (আয়-ব্যয়)',
            self::REPORTS => 'রিপোর্ট',
        ];
    }

    public static function isEnabled(?object $workspace, string $module): bool
    {
        if (!$workspace) {
            return true;
        }
        $disabled = self::disabledList($workspace);
        return !in_array($module, $disabled, true);
    }

    /** @return string[] */
    public static function disabledList(object $workspace): array
    {
        $raw = (string) ($workspace->disabled_modules ?? '');
        return array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($slug) => $slug !== ''));
    }
}
