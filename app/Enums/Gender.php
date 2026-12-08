<?php

namespace App\Enums;

enum Gender: string
{
    case MALE = 'male';
    case FEMALE = 'female';
    case OTHER = 'other';
    case NOT_SPECIFIED = 'not_specified';

    public function label(): string
    {
        return match ($this) {
            self::MALE => 'Masculin',
            self::FEMALE => 'Féminin',
            self::OTHER => 'Autre',
            self::NOT_SPECIFIED => 'Non renseigné',
        };
    }
}
