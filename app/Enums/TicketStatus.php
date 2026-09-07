<?php

namespace App\Enums;

enum TicketStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case EnRoute = 'en_route';
    case Arrived = 'arrived';
    case InProgress = 'in_progress';
    case AwaitingAct = 'awaiting_act';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return $this === self::Closed || $this === self::Cancelled;
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'Новая',
            self::Assigned => 'Назначена',
            self::EnRoute => 'Выехал',
            self::Arrived => 'Прибыл',
            self::InProgress => 'В работе',
            self::AwaitingAct => 'Ожидает акт',
            self::Closed => 'Закрыта',
            self::Cancelled => 'Отменена',
        };
    }

    public function nextForSpecialist(): ?self
    {
        return match ($this) {
            self::Assigned => self::EnRoute,
            self::EnRoute => self::Arrived,
            self::Arrived => self::InProgress,
            self::InProgress => self::AwaitingAct,
            default => null,
        };
    }
}
