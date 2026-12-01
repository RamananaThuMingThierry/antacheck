<?php

namespace App\Enums;

enum SubscriptionItemType: string
{
    case PLAN = 'plan';
    case MODULE = 'module';
    case ADDON = 'addon';

    public function label(): string
    {
        return match ($this) {
            self::PLAN => 'Offre principale',
            self::MODULE => 'Module',
            self::ADDON => 'Option supplémentaire',
        };
    }
}