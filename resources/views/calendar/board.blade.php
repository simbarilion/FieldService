<div class="panel overflow-hidden">
    <div class="overflow-x-auto p-4">
        @if ($rows->isEmpty())
            <p class="text-sm text-navy-500">На выбранный период заявок нет.</p>
        @elseif ($view === 'week')
            <table class="min-w-full text-left text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="py-2 pr-3 font-medium">Специалист</th>
                        @foreach ($days as $day)
                            <th class="py-2 px-2 font-medium whitespace-nowrap">{{ ['пн', 'вт', 'ср', 'чт', 'пт', 'сб', 'вс'][$day->dayOfWeekIso - 1] }} {{ $day->format('d.m') }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b align-top">
                            <td class="py-2 pr-3 whitespace-nowrap">{{ $row['label'] }}</td>
                            @foreach ($days as $day)
                                <td class="py-2 px-2">
                                    <div class="space-y-1">
                                        @foreach ($row['cells'][$day->toDateString()] as $ticket)
                                            @include('office.calendar.partials.ticket', ['ticket' => $ticket, 'ticketShowRoute' => $ticketShowRoute])
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <table class="min-w-full text-left text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="py-2 pr-3 font-medium">Специалист</th>
                        @foreach ($hours as $hour)
                            <th class="py-2 px-2 font-medium whitespace-nowrap">{{ sprintf('%02d:00', $hour) }}</th>
                        @endforeach
                        @if ($hasOverflow)
                            <th class="py-2 px-2 font-medium whitespace-nowrap">Другое время</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b align-top">
                            <td class="py-2 pr-3 whitespace-nowrap">{{ $row['label'] }}</td>
                            @foreach ($hours as $hour)
                                <td class="py-2 px-2">
                                    <div class="space-y-1">
                                        @foreach ($row['cells'][$hour] as $ticket)
                                            @include('office.calendar.partials.ticket', ['ticket' => $ticket, 'ticketShowRoute' => $ticketShowRoute])
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                            @if ($hasOverflow)
                                <td class="py-2 px-2">
                                    <div class="space-y-1">
                                        @foreach ($row['overflow'] as $ticket)
                                            @include('office.calendar.partials.ticket', ['ticket' => $ticket, 'ticketShowRoute' => $ticketShowRoute])
                                        @endforeach
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
