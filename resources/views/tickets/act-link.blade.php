@if ($ticket->status !== \App\Enums\TicketStatus::Cancelled && filled($ticket->report?->comment))
    <a
        href="{{ route('tickets.act', $ticket) }}"
        class="panel block w-full text-center p-4 text-lg font-medium text-navy-700"
    >Скачать акт для печати</a>
@endif
