<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketEvent;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class ActPdfGenerator
{
    public function generate(Ticket $ticket): string
    {
        if ($ticket->status === TicketStatus::Cancelled) {
            throw new DomainException('Нельзя сформировать акт по отменённой заявке.');
        }

        $ticket->loadMissing([
            'client',
            'site',
            'workType',
            'specialist',
            'report',
            'materials',
            'events',
        ]);

        if (! filled($ticket->report?->comment)) {
            throw new DomainException('Сначала заполните отчёт');
        }

        $pdf = Pdf::loadView('acts.ticket', [
            'ticket' => $ticket,
            'company' => config('fieldservice.company_name'),
            'times' => $this->times($ticket),
        ])->setPaper('a4');

        $path = 'tickets/'.$ticket->id.'/act-'.$ticket->number.'.pdf';
        Storage::disk('local')->put($path, $pdf->output());

        $ticket->report->update([
            'pdf_path' => $path,
            'pdf_generated_at' => now(),
        ]);

        return $path;
    }

    /**
     * @return array{created: ?Carbon, assigned: ?Carbon, arrived: ?Carbon, finished: ?Carbon}
     */
    private function times(Ticket $ticket): array
    {
        return [
            'created' => $ticket->created_at,
            'assigned' => $this->eventTime($ticket, TicketStatus::Assigned),
            'arrived' => $this->eventTime($ticket, TicketStatus::Arrived),
            'finished' => $this->eventTime($ticket, TicketStatus::AwaitingAct)
                ?? $this->eventTime($ticket, TicketStatus::InProgress),
        ];
    }

    private function eventTime(Ticket $ticket, TicketStatus $status): ?Carbon
    {
        $event = $ticket->events
            ->sortBy('created_at')
            ->first(fn (TicketEvent $event): bool => $event->to_status === $status);

        return $event?->created_at;
    }
}
