<x-office-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="page-title">Календарь</h2>
            <div class="flex items-center gap-3 text-sm">
                <a
                    href="{{ route('calendar', ['view' => 'day', 'date' => $date->toDateString()]) }}"
                    class="{{ $view === 'day' ? 'text-navy-800 font-medium' : 'link' }}"
                >День</a>
                <a
                    href="{{ route('calendar', ['view' => 'week', 'date' => $date->toDateString()]) }}"
                    class="{{ $view === 'week' ? 'text-navy-800 font-medium' : 'link' }}"
                >Неделя</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="panel p-4 text-sm">
                <div class="flex items-center gap-2 md:flex-wrap md:gap-4">
                    <a href="{{ route('calendar', ['view' => $view, 'date' => $prevDate->toDateString()]) }}" class="link shrink-0">← Назад</a>
                    <form method="GET" action="{{ route('calendar') }}" class="min-w-0 flex-1 md:flex-none flex items-center gap-2">
                        <input type="hidden" name="view" value="{{ $view }}">
                        <input
                            type="date"
                            name="date"
                            value="{{ $date->toDateString() }}"
                            class="w-full min-w-0 rounded-xl border-navy-200 text-sm md:w-auto"
                            onchange="this.form.submit()"
                        >
                        <button type="submit" class="hidden md:inline link">Показать</button>
                    </form>
                    <a href="{{ route('calendar', ['view' => $view, 'date' => $nextDate->toDateString()]) }}" class="link shrink-0">Вперёд →</a>
                    <span class="hidden md:inline text-navy-500">
                        @if ($view === 'week')
                            {{ $from->format('d.m.Y') }} — {{ $to->format('d.m.Y') }}
                        @else
                            {{ $date->format('d.m.Y') }}
                        @endif
                    </span>
                </div>
            </div>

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
                                                        @include('office.calendar.partials.ticket', ['ticket' => $ticket])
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
                                                        @include('office.calendar.partials.ticket', ['ticket' => $ticket])
                                                    @endforeach
                                                </div>
                                            </td>
                                        @endforeach
                                        @if ($hasOverflow)
                                            <td class="py-2 px-2">
                                                <div class="space-y-1">
                                                    @foreach ($row['overflow'] as $ticket)
                                                        @include('office.calendar.partials.ticket', ['ticket' => $ticket])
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
        </div>
    </div>
</x-office-layout>
