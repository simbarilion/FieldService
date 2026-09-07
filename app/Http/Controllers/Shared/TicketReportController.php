<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketReportController extends Controller
{
    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('recordWork', $ticket);

        $data = $request->validate([
            'comment' => ['required', 'string'],
        ]);

        $ticket->report()->updateOrCreate(
            ['ticket_id' => $ticket->id],
            ['comment' => $data['comment']],
        );

        return back();
    }
}
