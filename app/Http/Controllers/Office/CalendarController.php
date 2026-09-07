<?php

namespace App\Http\Controllers\Office;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);

        $view = in_array($request->query('view'), ['day', 'week'], true)
            ? $request->string('view')->toString()
            : 'day';

        $date = $request->date('date')?->startOfDay() ?? now()->startOfDay();

        if ($view === 'week') {
            $from = $date->copy()->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
            $to = $date->copy()->endOfWeek(CarbonInterface::SUNDAY)->endOfDay();
        } else {
            $from = $date->copy()->startOfDay();
            $to = $date->copy()->endOfDay();
        }

        $tickets = Ticket::query()
            ->with(['specialist', 'client', 'site', 'workType'])
            ->where('status', '!=', TicketStatus::Cancelled)
            ->whereBetween('planned_at', [$from, $to])
            ->orderBy('planned_at')
            ->get();

        $hours = range(7, 20);
        $days = collect();
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $days->push($day->copy());
        }

        $rows = $tickets
            ->groupBy(fn (Ticket $ticket): int => $ticket->specialist_id ?? 0)
            ->map(function (Collection $group) use ($view, $hours, $days): array {
                $specialist = $group->first()?->specialist;

                $cells = [];
                if ($view === 'week') {
                    foreach ($days as $day) {
                        $cells[$day->toDateString()] = $group
                            ->filter(fn (Ticket $ticket): bool => $ticket->planned_at->isSameDay($day))
                            ->values();
                    }
                } else {
                    foreach ($hours as $hour) {
                        $cells[$hour] = $group
                            ->filter(fn (Ticket $ticket): bool => (int) $ticket->planned_at->format('G') === $hour)
                            ->values();
                    }
                }

                $overflow = $view === 'day'
                    ? $group->filter(function (Ticket $ticket) use ($hours): bool {
                        return ! in_array((int) $ticket->planned_at->format('G'), $hours, true);
                    })->values()
                    : collect();

                return [
                    'specialist' => $specialist,
                    'label' => $specialist?->name ?? 'Не назначен',
                    'cells' => $cells,
                    'overflow' => $overflow,
                ];
            })
            ->sortBy('label')
            ->values();

        $hasOverflow = $rows->contains(fn (array $row): bool => $row['overflow']->isNotEmpty());

        return view('office.calendar.index', [
            'view' => $view,
            'date' => $date,
            'from' => $from,
            'to' => $to,
            'hours' => $hours,
            'days' => $days,
            'rows' => $rows,
            'hasOverflow' => $hasOverflow,
            'prevDate' => $view === 'week' ? $date->copy()->subWeek() : $date->copy()->subDay(),
            'nextDate' => $view === 'week' ? $date->copy()->addWeek() : $date->copy()->addDay(),
        ]);
    }
}
