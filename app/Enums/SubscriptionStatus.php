<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case PENDING = 'pending';
    case TRIAL = 'trial';
    case ACTIVE = 'active';
    case PAST_DUE = 'past_due';
    case SUSPENDED = 'suspended';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::TRIAL => 'Période d’essai',
            self::ACTIVE => 'Actif',
            self::PAST_DUE => 'Paiement en retard',
            self::SUSPENDED => 'Suspendu',
            self::EXPIRED => 'Expiré',
            self::CANCELLED => 'Résilié',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDING => 'gray',
            self::TRIAL => 'blue',
            self::ACTIVE => 'green',
            self::PAST_DUE => 'orange',
            self::SUSPENDED => 'red',
            self::EXPIRED => 'gray',
            self::CANCELLED => 'red',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::EXPIRED,
            self::CANCELLED,
        ], true);
    }

    public function isRunning(): bool
    {
        return in_array($this, [
            self::TRIAL,
            self::ACTIVE,
            self::PAST_DUE,
        ], true);
    }
}