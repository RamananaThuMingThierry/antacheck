<?php

namespace App\Enums;

enum PositionLevel: string
{
    case EXECUTIVE = 'executive';
    case DIRECTOR = 'director';
    case MANAGER = 'manager';
    case SUPERVISOR = 'supervisor';
    case SENIOR = 'senior';
    case INTERMEDIATE = 'intermediate';
    case JUNIOR = 'junior';
    case OPERATIONAL = 'operational';
    case INTERN = 'intern';

    public function label(): string
    {
        return match ($this) {
            self::EXECUTIVE => 'Direction générale',
            self::DIRECTOR => 'Directeur',
            self::MANAGER => 'Responsable',
            self::SUPERVISOR => 'Superviseur',
            self::SENIOR => 'Senior',
            self::INTERMEDIATE => 'Intermédiaire',
            self::JUNIOR => 'Junior',
            self::OPERATIONAL => 'Opérationnel',
            self::INTERN => 'Stagiaire',
        };
    }
}
