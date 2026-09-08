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
            self::Free => 'bg-navy-300',
            self::EnRoute => 'bg-amber-400',
            self::OnSite => 'bg-navy-600',
            self::FinishingAct => 'bg-sky',
        };
    }
}
