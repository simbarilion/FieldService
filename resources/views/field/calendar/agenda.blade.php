@php
    $row = $rows->first();
@endphp

<div class="panel calendar-agenda overflow-hidden p-4">
    @if ($view === 'week')
        <div class="divide-y divide-navy-100">
            @foreach ($days as $day)
                <div class="flex gap-3 py-3 first:pt-0 last:pb-0">
                    <p class="w-[4.5rem] shrink-0 text-sm font-medium text-navy-800">
                        {{ ['пн', 'вт', 'ср', 'чт', 'пт', 'сб', 'вс'][$day->dayOfWeekIso - 1] }} {{ $day->format('d.m') }}
                    </p>
                    <div class="min-w-0 flex-1 space-y-2">
                        @forelse ($row['cells'][$day->toDateString()] ?? [] as $ticket)
                            @include('office.calendar.partials.ticket', ['ticket' => $ticket, 'ticketShowRoute' => $ticketShowRoute, 'wide' => true])
                        @empty
                            <p class="text-sm text-navy-400">Нет заявок</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="divide-y divide-navy-100">
            @foreach ($hours as $hour)
                <div class="flex gap-3 py-3 first:pt-0 last:pb-0">
                    <p class="w-[4.5rem] shrink-0 text-sm font-medium text-navy-800">{{ sprintf('%02d:00', $hour) }}</p>
                    <div class="min-w-0 flex-1 space-y-2">
                        @forelse ($row['cells'][$hour] ?? [] as $ticket)
                            @include('office.calendar.partials.ticket', ['ticket' => $ticket, 'ticketShowRoute' => $ticketShowRoute, 'wide' => true])
                        @empty
                            <p class="text-sm text-navy-400">Нет заявок</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
            @if ($hasOverflow)
                <div class="flex gap-3 py-3 last:pb-0">
                    <p class="w-[4.5rem] shrink-0 text-sm font-medium text-navy-800">Другое</p>
                    <div class="min-w-0 flex-1 space-y-2">
                        @foreach ($row['overflow'] ?? [] as $ticket)
                            @include('office.calendar.partials.ticket', ['ticket' => $ticket, 'ticketShowRoute' => $ticketShowRoute, 'wide' => true])
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
