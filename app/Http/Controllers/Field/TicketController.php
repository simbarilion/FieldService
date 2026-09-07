<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketStatusService;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function show(Ticket $ticket, TicketStatusService $statuses): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'client',
            'site',
            'workType',
            'events' => fn ($query) => $query->latest(),
            'events.user',
            'photos',
            'materials',
            'report',
        ]);

        return view('field.tickets.show', [
            'ticket' => $ticket,
            'nextStatus' => $ticket->status->nextForSpecialist(),
            'missingCloseRequirements' => $statuses->missingCloseRequirements($ticket),
        ]);
    }
}
