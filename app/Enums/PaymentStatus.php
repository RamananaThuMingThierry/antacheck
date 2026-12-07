<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::PROCESSING => 'En cours de traitement',
            self::VERIFIED => 'Vérifié',
            self::REJECTED => 'Rejeté',
            self::FAILED => 'Échoué',
            self::CANCELLED => 'Annulé',
        };
    }

    public function isVerified(): bool
    {
        return $this === self::VERIFIED;
    }

    public function canBeVerified(): bool
    {
        return in_array($this, [
            self::PENDING,
            self::PROCESSING,
        ], true);
    }

    public function canBeCancelled(): bool
    {
        return $this === self::PENDING;
    }
}