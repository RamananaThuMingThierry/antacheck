<?php

namespace App\Enums;

enum SiteStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case SUSPENDED = 'suspended';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Actif',
            self::INACTIVE => 'Inactif',
            self::SUSPENDED => 'Suspendu',
            self::CLOSED => 'Fermé',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }
}