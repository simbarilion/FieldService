<?php

namespace App\Services;

use App\Enums\SpecialistPresence;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class SpecialistPresenceResolver
{
    public function for(User $specialist): SpecialistPresence
    {
        $statuses = Ticket::query()
            ->where('specialist_id', $specialist->id)
            ->whereIn('status', [
                TicketStatus::EnRoute,
                TicketStatus::Arrived,
                TicketStatus::InProgress,
                TicketStatus::AwaitingAct,
            ])
            ->pluck('status');

        foreach ([TicketStatus::InProgress, TicketStatus::Arrived, TicketStatus::EnRoute, TicketStatus::AwaitingAct] as $status) {
            if ($statuses->contains($status)) {
                return match ($status) {
                    TicketStatus::InProgress, TicketStatus::Arrived => SpecialistPresence::OnSite,
                    TicketStatus::EnRoute => SpecialistPresence::EnRoute,
                    TicketStatus::AwaitingAct => SpecialistPresence::FinishingAct,
                    default => SpecialistPresence::Free,
                };
            }
        }

        return SpecialistPresence::Free;
    }
}
