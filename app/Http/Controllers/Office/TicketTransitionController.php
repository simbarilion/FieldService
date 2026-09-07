<?php

namespace App\Http\Controllers\Office;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketTransitionController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketStatusService $statuses): RedirectResponse
    {
        $this->authorize('transition', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
        ]);

        try {
            $statuses->transition($ticket, $request->user(), TicketStatus::from($data['status']));
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back();
    }

    public function cancel(Request $request, Ticket $ticket, TicketStatusService $statuses): RedirectResponse
    {
        $this->authorize('cancel', $ticket);

        try {
            $statuses->cancel($ticket, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back();
    }
}
