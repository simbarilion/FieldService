<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\CalendarBoard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request, CalendarBoard $board): View
    {
        $this->authorize('viewAny', Ticket::class);

        return view('office.calendar.index', [
            ...$board->build($request),
            'calendarRoute' => 'calendar',
            'ticketShowRoute' => 'tickets.show',
        ]);
    }
}
