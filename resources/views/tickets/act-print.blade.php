@if ($ticket->status !== \App\Enums\TicketStatus::Cancelled)
    <div class="panel p-5 space-y-4">
        <h3 class="font-display text-lg text-navy-800">Распечатать акт</h3>
        <p class="text-sm text-navy-600">Можно распечатать до выезда. Комментарий и пустые строки материалов дописывают от руки.</p>
        @include('tickets.materials')
        <a
            href="{{ route('tickets.act', $ticket) }}"
            class="block w-full rounded-full bg-navy-700 text-center text-white font-medium py-3 px-5 hover:bg-navy-800"
        >Скачать PDF</a>
    </div>
@endif
