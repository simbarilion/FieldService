<?php

namespace App\Enums;

enum SpecialistPresence: string
{
    case Free = 'free';
    case EnRoute = 'en_route';
    case OnSite = 'on_site';
    case FinishingAct = 'finishing_act';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Свободен',
            self::EnRoute => 'В пути',
            self::OnSite => 'На объекте',
            self::FinishingAct => 'Завершает акт',
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::Free => 'bg-gray-400',
            self::EnRoute => 'bg-yellow-400',
            self::OnSite => 'bg-green-500',
            self::FinishingAct => 'bg-blue-500',
        };
    }
}
