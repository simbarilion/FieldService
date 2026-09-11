<?php

namespace App\Http\Controllers\Field;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TodayController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tickets = Ticket::query()
            ->with(['client', 'site', 'workType'])
            ->where('specialist_id', $request->user()->id)
            ->whereDate('planned_at', now()->toDateString())
            ->where('status', '!=', TicketStatus::Cancelled)
            ->orderBy('planned_at')
            ->get();

        return view('field.today', [
            'tickets' => $tickets,
            'vapidPublic' => config('webpush.vapid_public'),
        ]);
    }
}
