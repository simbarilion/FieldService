<?php

namespace App\Enums;

enum UserRole: string
{
    case Manager = 'manager';
    case Dispatcher = 'dispatcher';
    case Specialist = 'specialist';

    public function isOffice(): bool
    {
        return $this === self::Manager || $this === self::Dispatcher;
    }

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Руководитель',
            self::Dispatcher => 'Диспетчер',
            self::Specialist => 'Специалист',
        };
    }
}
