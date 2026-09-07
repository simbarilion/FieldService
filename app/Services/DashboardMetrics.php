<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Support\Carbon;

class DashboardMetrics
{
    /**
     * @return array{new: int, in_work: int, closed: int, overdue: int}
     */
    public function forDay(Carbon $day): array
    {
        $start = $day->copy()->startOfDay();
        $end = $day->copy()->endOfDay();
        $overdueAt = $day->isSameDay(now()) ? now() : $end;

        return [
            'new' => Ticket::query()
                ->where('status', TicketStatus::New)
                ->whereBetween('created_at', [$start, $end])
                ->count(),
            'in_work' => Ticket::query()
                ->whereIn('status', [
                    TicketStatus::Assigned,
                    TicketStatus::EnRoute,
                    TicketStatus::Arrived,
                    TicketStatus::InProgress,
                    TicketStatus::AwaitingAct,
                ])
                ->count(),
            'closed' => Ticket::query()
                ->where('status', TicketStatus::Closed)
                ->whereBetween('closed_at', [$start, $end])
                ->count(),
            'overdue' => Ticket::query()
                ->where('planned_at', '<', $overdueAt)
                ->whereNotIn('status', [TicketStatus::Closed, TicketStatus::Cancelled])
                ->count(),
        ];
    }
}
