<?php

namespace App\Enums;

enum InvoiceItemType: string
{
    case PLAN = 'plan';
    case MODULE = 'module';
    case ADDON = 'addon';
    case SERVICE = 'service';
    case ADJUSTMENT = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::PLAN => 'Abonnement principal',
            self::MODULE => 'Module supplémentaire',
            self::ADDON => 'Option supplémentaire',
            self::SERVICE => 'Service',
            self::ADJUSTMENT => 'Ajustement',
        };
    }
}