<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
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
            'overdue' => $this->overdueQuery($overdueAt)->count(),
        ];
    }

    /**
     * @return array{
     *     awaiting_act_count: int,
     *     planned_today: int,
     *     overdue_tickets: \Illuminate\Support\Collection<int, Ticket>,
     *     awaiting_act_tickets: \Illuminate\Support\Collection<int, Ticket>,
     *     today_tickets: \Illuminate\Support\Collection<int, Ticket>
     * }
     */
    public function queues(Carbon $day): array
    {
        $start = $day->copy()->startOfDay();
        $end = $day->copy()->endOfDay();
        $overdueAt = $day->isSameDay(now()) ? now() : $end;

        return [
            'awaiting_act_count' => Ticket::query()
                ->where('status', TicketStatus::AwaitingAct)
                ->count(),
            'planned_today' => Ticket::query()
                ->whereBetween('planned_at', [$start, $end])
                ->where('status', '!=', TicketStatus::Cancelled)
                ->count(),
            'overdue_tickets' => $this->overdueQuery($overdueAt)
                ->with(['client', 'specialist'])
                ->orderBy('planned_at')
                ->limit(8)
                ->get(),
            'awaiting_act_tickets' => Ticket::query()
                ->with(['client', 'specialist'])
                ->where('status', TicketStatus::AwaitingAct)
                ->orderBy('planned_at')
                ->limit(8)
                ->get(),
            'today_tickets' => Ticket::query()
                ->with(['client', 'specialist', 'workType'])
                ->whereBetween('planned_at', [$start, $end])
                ->where('status', '!=', TicketStatus::Cancelled)
                ->orderBy('planned_at')
                ->limit(8)
                ->get(),
        ];
    }

    /**
     * @return Builder<Ticket>
     */
    private function overdueQuery(Carbon $overdueAt): Builder
    {
        return Ticket::query()
            ->where('planned_at', '<', $overdueAt)
            ->whereNotIn('status', [TicketStatus::Closed, TicketStatus::Cancelled]);
    }
}
