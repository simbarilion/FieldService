<a
    href="{{ route('tickets.show', $ticket) }}"
    class="block rounded bg-indigo-50 px-1.5 py-1 text-indigo-700 hover:bg-indigo-100"
>
    <span class="font-medium">{{ $ticket->number }}</span>
    <span class="block text-xs text-gray-500">{{ $ticket->planned_at->format('H:i') }}</span>
    @if ($ticket->client)
        <span class="block text-xs text-gray-600 truncate max-w-[9rem]">{{ $ticket->client->name }}</span>
    @endif
    <span class="block text-xs text-gray-500">{{ $ticket->status->label() }}</span>
</a>
