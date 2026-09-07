<?php

namespace App\Enums;

enum PhotoKind: string
{
    case Before = 'before';
    case After = 'after';
    case Act = 'act';

    public function label(): string
    {
        return match ($this) {
            self::Before => 'До',
            self::After => 'После',
            self::Act => 'Акт',
        };
    }
}
