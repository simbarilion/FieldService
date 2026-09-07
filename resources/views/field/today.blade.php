<x-field-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Сегодня</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 space-y-3">
            @forelse ($tickets as $ticket)
                <a href="{{ route('field.tickets.show', $ticket) }}" class="block bg-white shadow-sm rounded-lg p-5">
                    <p class="text-2xl font-semibold">{{ $ticket->planned_at->format('H:i') }}</p>
                    <p class="mt-1 text-lg">{{ $ticket->client->name }}</p>
                    <p class="text-gray-500">{{ $ticket->workType->name }}</p>
                    <p class="mt-2 text-sm text-gray-400">Заявка №{{ $ticket->number }} · {{ $ticket->status->label() }}</p>
                </a>
            @empty
                <p class="bg-white shadow-sm rounded-lg p-6 text-gray-500">На сегодня заявок нет.</p>
            @endforelse
        </div>
    </div>
</x-field-layout>
