<?php

namespace App\Services;

use App\Models\Ticket;

class TicketNumberGenerator
{
    public function next(): int
    {
        $max = (int) Ticket::query()->max('number');

        return $max > 0 ? $max + 1 : 1001;
    }
}
