<x-field-layout>
    <x-slot name="header">
        <h2 class="page-title">
            <a href="{{ route('field.today') }}" class="text-navy-800">Сегодня</a>
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 space-y-3">
            @forelse ($tickets as $ticket)
                <a href="{{ route('field.tickets.show', $ticket) }}" class="panel block p-5 transition hover:bg-white">
                    <p class="font-display text-3xl text-navy-800">{{ $ticket->planned_at->format('H:i') }}</p>
                    <p class="mt-1 text-lg">{{ $ticket->client->name }}</p>
                    <p class="text-navy-500">{{ $ticket->workType->name }}</p>
                    <p class="mt-2 text-sm text-navy-400">Заявка №{{ $ticket->number }} · {{ $ticket->status->label() }}</p>
                </a>
            @empty
                <p class="panel p-6 text-navy-500">На сегодня заявок нет.</p>
            @endforelse
        </div>
    </div>
</x-field-layout>
