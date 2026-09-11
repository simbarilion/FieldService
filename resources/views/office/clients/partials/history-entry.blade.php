<article data-history-entry class="block w-full py-4 space-y-1">
    <p class="font-medium text-navy-800">{{ $entry->visitedAt->format('d.m.Y') }}</p>
    <p class="text-sm text-navy-800">{{ $entry->ticket->workType?->name }}</p>
    <p class="text-sm text-navy-600">{{ $entry->ticket->specialist?->name }}</p>
    @if ($entry->durationLabel())
        <p class="text-sm text-navy-700">{{ $entry->durationLabel() }}</p>
    @endif
    @include('office.clients.partials.history-act', ['entry' => $entry])
</article>
