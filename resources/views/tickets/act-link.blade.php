@if ($ticket->status !== \App\Enums\TicketStatus::Cancelled && filled($ticket->report?->comment))
    <a
        href="{{ route('tickets.act', $ticket) }}"
        class="block w-full text-center bg-white shadow-sm sm:rounded-lg p-4 text-lg font-medium text-indigo-700"
    >Скачать акт для печати</a>
@endif
