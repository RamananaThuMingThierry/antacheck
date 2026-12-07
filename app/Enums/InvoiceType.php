<?php

namespace App\Enums;

enum InvoiceType: string
{
    case SUBSCRIPTION = 'subscription';
    case RENEWAL = 'renewal';
    case UPGRADE = 'upgrade';
    case ADDON = 'addon';
    case ADJUSTMENT = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::SUBSCRIPTION => 'Nouvel abonnement',
            self::RENEWAL => 'Renouvellement',
            self::UPGRADE => 'Changement d’offre',
            self::ADDON => 'Option supplémentaire',
            self::ADJUSTMENT => 'Ajustement',
        };
    }
}