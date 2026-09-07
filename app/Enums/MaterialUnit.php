<?php

namespace App\Enums;

enum MaterialUnit: string
{
    case Pcs = 'pcs';
    case M = 'm';
    case Kg = 'kg';

    public function label(): string
    {
        return match ($this) {
            self::Pcs => 'шт',
            self::M => 'м',
            self::Kg => 'кг',
        };
    }
}
