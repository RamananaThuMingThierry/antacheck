<?php

namespace App\Enums;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

enum UserStatus: string
{
    case PENDING = 'PENDING';
    case ACTIVE = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case SUSPENDED = 'SUSPENDED';
    case BLOCKED = 'BLOCKED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::ACTIVE => 'Actif',
            self::INACTIVE => 'Inactif',
            self::SUSPENDED => 'Suspendu',
            self::BLOCKED => 'Bloqué',
        };
    }

    public function canAuthenticate(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::ACTIVE;
    }
}