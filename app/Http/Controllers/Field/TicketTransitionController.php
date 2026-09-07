<?php

namespace App\Http\Controllers\Field;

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
        $this->authorize('view', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
        ]);

        try {
            $statuses->transition(
                $ticket,
                $request->user(),
                TicketStatus::from($data['status']),
                $request->filled('lat') ? (float) $data['lat'] : null,
                $request->filled('lng') ? (float) $data['lng'] : null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back();
    }
}
