<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Support\Carbon;

final class SiteHistoryEntry
{
    public function __construct(
        public readonly Ticket $ticket,
        public readonly Carbon $visitedAt,
        public readonly ?int $durationMinutes,
        public readonly bool $hasSignedPdf,
    ) {}

    public static function fromTicket(Ticket $ticket): self
    {
        $ticket->loadMissing(['events', 'report']);

        $arrivedAt = $ticket->events
            ->filter(fn ($event): bool => $event->to_status === TicketStatus::Arrived)
            ->sortBy('created_at')
            ->first()
            ?->created_at;

        $visitedAt = $arrivedAt ?? $ticket->closed_at ?? $ticket->created_at;
        $durationMinutes = null;

        if ($arrivedAt && $ticket->closed_at) {
            $durationMinutes = max(0, (int) floor(($ticket->closed_at->getTimestamp() - $arrivedAt->getTimestamp()) / 60));
        }

        return new self(
            ticket: $ticket,
            visitedAt: $visitedAt,
            durationMinutes: $arrivedAt ? $durationMinutes : null,
            hasSignedPdf: filled($ticket->report?->signed_pdf_path),
        );
    }

    public function durationLabel(): ?string
    {
        if ($this->durationMinutes === null) {
            return null;
        }

        $hours = intdiv($this->durationMinutes, 60);
        $minutes = $this->durationMinutes % 60;

        if ($hours > 0 && $minutes > 0) {
            return $hours.' ч '.$minutes.' мин';
        }

        if ($hours > 0) {
            return $hours.' ч';
        }

        return $minutes.' мин';
    }
}
