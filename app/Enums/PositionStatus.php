<?php

namespace App\Enums;

enum PositionStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Actif',
            self::INACTIVE => 'Inactif',
            self::ARCHIVED => 'Archivé',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }
}
