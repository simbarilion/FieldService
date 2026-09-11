<?php

namespace App\Http\Controllers\Field;

use App\Http\Controllers\Controller;
use App\Services\CalendarBoard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request, CalendarBoard $board): View
    {
        return view('field.calendar.index', [
            ...$board->build($request, $request->user()->id),
            'calendarRoute' => 'field.calendar',
            'ticketShowRoute' => 'field.tickets.show',
        ]);
    }
}
