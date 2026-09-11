<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->isOffice();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->role->isOffice()) {
            return true;
        }

        return (int) $ticket->specialist_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role->isOffice();
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $user->role->isOffice()
            && in_array($ticket->status, [TicketStatus::New, TicketStatus::Assigned], true);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->role->isOffice();
    }

    public function cancel(User $user, Ticket $ticket): bool
    {
        return $user->role->isOffice();
    }

    public function transition(User $user, Ticket $ticket): bool
    {
        return $user->role->isOffice();
    }

    public function recordWork(User $user, Ticket $ticket): bool
    {
        if ($ticket->status === TicketStatus::Closed) {
            return false;
        }

        return $this->view($user, $ticket);
    }

    public function close(User $user, Ticket $ticket): bool
    {
        if ($ticket->status === TicketStatus::Closed) {
            return false;
        }

        return $this->view($user, $ticket);
    }

    public function uploadSignedAct(User $user, Ticket $ticket): bool
    {
        return $user->role->isOffice() && $ticket->status !== TicketStatus::Cancelled;
    }
}
