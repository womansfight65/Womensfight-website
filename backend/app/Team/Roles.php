<?php

namespace CrmSaas\Team;

/** Workspace-member role definitions and the capability matrix enforced in controllers. */
class Roles
{
    public const OWNER = 'owner';
    public const ADMIN = 'admin';
    public const MANAGER = 'manager';
    public const EMPLOYEE = 'employee';

    /** @return array<string,string> role slug => Bengali label */
    public static function labels(): array
    {
        return [
            self::OWNER => 'মালিক',
            self::ADMIN => 'অ্যাডমিন',
            self::MANAGER => 'ম্যানেজার',
            self::EMPLOYEE => 'কর্মচারী',
        ];
    }

    /** Roles an owner/admin may assign to a member; "owner" is set only at workspace creation. */
    public static function assignable(): array
    {
        return [self::ADMIN, self::MANAGER, self::EMPLOYEE];
    }

    /** workspace_members.role predates this system as a free-text column; normalize legacy/unknown values. */
    public static function normalize(?string $role): string
    {
        $role = strtolower(trim((string) $role));
        if (in_array($role, [self::OWNER, self::ADMIN, self::MANAGER, self::EMPLOYEE], true)) {
            return $role;
        }
        return self::EMPLOYEE;
    }

    /** @return array<string,string[]> capability => roles allowed to use it */
    private static function matrix(): array
    {
        return [
            'manage_team' => [self::OWNER, self::ADMIN],
            'manage_settings' => [self::OWNER, self::ADMIN],
            'view_financials' => [self::OWNER, self::ADMIN, self::MANAGER],
            'delete_records' => [self::OWNER, self::ADMIN, self::MANAGER],
        ];
    }

    public static function can(string $role, string $capability): bool
    {
        $allowed = self::matrix()[$capability] ?? [];
        return in_array(self::normalize($role), $allowed, true);
    }
}
