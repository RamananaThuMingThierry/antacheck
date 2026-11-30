<?php

namespace App\Enums;

enum RoleCode: string
{
    case SUPER_ADMIN = 'SUPER_ADMIN';
    case ADMIN = 'ADMIN';
    case HR = 'HR';
    case SUPER_AGENT = 'SUPER_AGENT';
    case AGENT = 'AGENT';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Administrateur',
            self::ADMIN => 'Administrateur',
            self::HR => 'Responsable RH',
            self::SUPER_AGENT => 'Super Agent',
            self::AGENT => 'Agent',
        };
    }

    public function canAccessWeb(): bool
    {
        return match ($this) {
            self::SUPER_ADMIN,
            self::ADMIN,
            self::HR,
            self::SUPER_AGENT => true,

            self::AGENT => false,
        };
    }

    public function canAccessMobile(): bool
    {
        return match ($this) {
            self::SUPER_AGENT,
            self::AGENT => true,

            default => false,
        };
    }
}