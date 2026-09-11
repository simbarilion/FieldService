<a
    href="{{ route($ticketShowRoute, $ticket) }}"
    class="block rounded-xl bg-sky/40 px-1.5 py-1 text-navy-700 hover:bg-sky/70"
>
    <span class="font-medium">{{ $ticket->number }}</span>
    <span class="block text-xs text-navy-500">{{ $ticket->planned_at->format('H:i') }}</span>
    @if ($ticket->client)
        <span class="block text-xs text-navy-600 {{ ($wide ?? false) ? '' : 'truncate max-w-[9rem]' }}">{{ $ticket->client->name }}</span>
    @endif
    <span class="block text-xs text-navy-500">{{ $ticket->status->label() }}</span>
</a>
