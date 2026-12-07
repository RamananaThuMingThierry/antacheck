<?php

namespace App\Enums;

enum SiteType: string
{
    case HEADQUARTERS = 'headquarters';
    case BRANCH = 'branch';
    case OFFICE = 'office';
    case WAREHOUSE = 'warehouse';
    case OPERATIONAL = 'operational';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::HEADQUARTERS => 'Siège social',
            self::BRANCH => 'Agence',
            self::OFFICE => 'Bureau',
            self::WAREHOUSE => 'Entrepôt',
            self::OPERATIONAL => 'Site d’exploitation',
            self::OTHER => 'Autre',
        };
    }
}